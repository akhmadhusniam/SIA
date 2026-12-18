<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Absensi;
use App\Models\Guru;
use App\Models\HariLibur;
use App\Models\Izin;
use App\Models\Jadwal;
use App\Models\JurnalMengajar;
use App\Models\Kelas;
use App\Models\Pembayaran;
use App\Models\Pendaftar;
use App\Models\Pengajaran;
use App\Models\Pengeluaran;
use App\Models\Pengumuman;
use App\Models\Siswa;
use App\Models\Tabungan;
use App\Models\Tagihan;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Support\Kas;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $tahun = TahunAjaran::aktif();
        $libur = HariLibur::pada(today()->toDateString());

        return (match ($user->role) {
            Role::Admin, Role::Kepsek => $this->sekolah($tahun, $libur),
            Role::Guru => $this->guru($user, $tahun),
            Role::Siswa => $this->siswa($user->siswa, $tahun),
        })->with('libur', $libur)->with('pengumuman', Pengumuman::latest()->latest('id')->limit(Pengumuman::DI_BERANDA)->get());
    }

    private function sekolah(?TahunAjaran $tahun, ?HariLibur $libur): View
    {
        $hari = today()->toDateString();
        // Absensi hanya ditagih pada hari yang ada di jadwal (Senin-Sabtu) dan bukan hari libur yang dicatat.
        $hariSekolah = $tahun && ! $libur && isset(Jadwal::HARI[today()->dayOfWeekIso]);

        return view('dashboard.sekolah', [
            'kelasBelumAbsen' => $hariSekolah ? Kelas::where('tahun_ajaran_id', $tahun->id)
                ->whereHas('siswa', fn ($q) => $q->where('status', 'aktif'))
                ->whereDoesntHave('siswa.absensi', fn ($q) => $q->where('tanggal', $hari))
                ->orderBy('nama')->get(['id', 'nama']) : collect(),
            'guruBelumAbsen' => $hariSekolah ? Guru::where('aktif', true)->whereDoesntHave('absensi', fn ($q) => $q->where('tanggal', $hari))->count() : 0,
            'seringAlpa' => Siswa::seringAlpa()->get(),
            // Biasanya diputuskan wali kelas; ditampilkan juga di sini supaya tidak menggantung saat wali kelas berhalangan.
            'izinMenunggu' => $tahun ? Izin::where('status', 'menunggu')->with(['siswa.kelas' => fn ($q) => $q->where('kelas.tahun_ajaran_id', $tahun->id)])->get()
                ->map(fn (Izin $i) => $i->siswa->kelas->first())->filter()->groupBy('id')->sortBy(fn ($k) => $k->first()->nama) : collect(),
            'siswaMenunggak' => Tagihan::belumLunas()->where('jatuh_tempo', '<', $hari)->distinct()->count('siswa_id'),
            'pendaftarBaru' => Pendaftar::where('status', 'baru')->toBase()->selectRaw('tahun_ajaran_id, count(*) as n')
                ->groupBy('tahun_ajaran_id')->orderByDesc('tahun_ajaran_id')->first(),
            'tahun' => $tahun,
            'jumlahSiswa' => Siswa::where('status', 'aktif')->count(),
            'jumlahGuru' => Guru::where('aktif', true)->count(),
            'jumlahKelas' => $tahun ? Kelas::where('tahun_ajaran_id', $tahun->id)->count() : 0,
            'absensi' => Absensi::where('tanggal', today()->toDateString())->toBase()
                ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'pemasukan' => Pembayaran::whereNull('dibatalkan_at')
                ->whereBetween('tanggal', [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()])->sum('jumlah'),
            'pengeluaran' => Pengeluaran::whereNull('dibatalkan_at')
                ->whereBetween('tanggal', [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()])->sum('jumlah'),
            'kas' => Kas::perTempat(Kas::ringkasan(today()->toDateString(), today()->toDateString())),
            'tunggakan' => Tagihan::totalSisa(Tagihan::where('jatuh_tempo', '<', today()->toDateString())),
        ]);
    }

    private function guru(User $user, ?TahunAjaran $tahun): View
    {
        return view('dashboard.guru', [
            'tahun' => $tahun,
            'kelas' => Kelas::untuk($user)->withCount('siswa')
                ->withExists(['siswa as sudah_absen' => fn ($q) => $q->whereHas('absensi', fn ($a) => $a->where('tanggal', today()->toDateString()))])->get(),
            'jadwalHariIni' => Jadwal::with('pengajaran.mapel', 'pengajaran.kelas')->where('hari', today()->dayOfWeekIso)
                ->whereRelation('pengajaran', 'guru_id', $user->guru->id)->whereRelation('pengajaran.kelas.tahunAjaran', 'aktif', true)->orderBy('mulai')->get(),
            'seringAlpa' => Siswa::seringAlpa()->whereRelation('kelas', 'wali_guru_id', $user->guru->id)->get(),
            'izinMenunggu' => ($perwalian = Kelas::where('wali_guru_id', $user->guru->id)->whereRelation('tahunAjaran', 'aktif', true)->pluck('id'))->isEmpty() ? collect()
                : Izin::where('status', 'menunggu')->whereHas('siswa.kelas', fn ($q) => $q->whereIn('kelas.id', $perwalian))
                    ->with(['siswa.kelas' => fn ($q) => $q->whereIn('kelas.id', $perwalian)])->orderBy('mulai')->get(),
            'jurnalHariIni' => JurnalMengajar::where('guru_id', $user->guru->id)->where('tanggal', today()->toDateString())->pluck('pengajaran_id'),
            'pengajaran' => Pengajaran::with('kelas', 'mapel')->where('guru_id', $user->guru->id)
                ->whereRelation('kelas.tahunAjaran', 'aktif', true)->get()->sortBy(['kelas.nama', 'mapel.urutan']),
        ]);
    }

    private function siswa(Siswa $siswa, ?TahunAjaran $tahun): View
    {
        $kelasAktif = $tahun ? $siswa->kelasPada($tahun) : null;

        return view('dashboard.siswa', [
            'siswa' => $siswa,
            'jadwalHariIni' => $kelasAktif ? Jadwal::with('pengajaran.mapel', 'pengajaran.guru')->where('hari', today()->dayOfWeekIso)
                ->whereRelation('pengajaran', 'kelas_id', $kelasAktif->id)->orderBy('mulai')->get() : collect(),
            'tahun' => $tahun,
            'bisaIzin' => (bool) $kelasAktif,
            'kelasAktif' => $kelasAktif?->load('wali'),
            'izin' => $siswa->izin()->with('pemutus', 'siswa')->latest()->limit(10)->get(),
            'tabungan' => $siswa->tabungan()->whereNull('dibatalkan_at')->orderByDesc('tanggal')->orderByDesc('id')->limit(10)->get(),
            'saldoTabungan' => Tabungan::saldo($siswa->id),
            // Pelanggaran tidak ditampilkan ke orang tua; sekolah yang memutuskan cara menyampaikannya.
            'prestasi' => $siswa->catatan()->where('jenis', 'prestasi')->with('kelas')->orderByDesc('tanggal')->get(),
            'kelas' => $siswa->kelas()->with('tahunAjaran', 'wali')->orderByDesc('kelas.tahun_ajaran_id')->get(),
            'absensi' => $tahun
                ? $siswa->absensi()->whereBetween('tanggal', [$tahun->rentang(1)[0], $tahun->rentang(2)[1]])->orderByDesc('tanggal')->get()
                : collect(),
            'tagihan' => $siswa->tagihan()->denganTerbayar()
                ->with(['pembayaran' => fn ($q) => $q->whereNull('dibatalkan_at')])->orderByDesc('periode')->get(),
        ]);
    }
}
