<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\HariLibur;
use App\Models\Jadwal;
use App\Models\JurnalMengajar;
use App\Models\Kelas;
use App\Models\Pengajaran;
use App\Models\TahunAjaran;
use App\Support\Excel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Guru mengisi jurnal miliknya sendiri; admin dan kepala sekolah hanya melihat dan mengekspor. */
class JurnalController extends Controller
{
    public function index(Request $request): View|BinaryFileResponse
    {
        $user = $request->user();
        $semua = $user->lihatSemua();
        $f = $request->validate([
            'bulan' => 'nullable|date_format:Y-m',
            'guru_id' => 'nullable|integer',
            'kelas_id' => 'nullable|integer',
            'pengajaran_id' => 'nullable|integer',
            'tanggal' => 'nullable|date_format:Y-m-d',
        ]);
        $awal = Carbon::createFromFormat('!Y-m', $f['bulan'] ?? substr($f['tanggal'] ?? today()->toDateString(), 0, 7));
        $query = JurnalMengajar::with('pengajaran.mapel', 'pengajaran.kelas', 'guru')
            ->whereBetween('tanggal', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()])
            ->when(! $semua, fn ($q) => $q->where('guru_id', $user->guru->id))
            ->when($semua ? $f['guru_id'] ?? null : null, fn ($q, $id) => $q->where('guru_id', $id))
            ->when($f['kelas_id'] ?? null, fn ($q, $id) => $q->whereRelation('pengajaran', 'kelas_id', $id))
            ->orderByDesc('tanggal')->orderBy('id');

        if ($request->boolean('ekspor')) {
            return Excel::unduh("jurnal-mengajar-{$awal->format('Y-m')}", ['Tanggal', 'Guru', 'Kelas', 'Mata Pelajaran', 'Materi', 'Catatan'],
                $query->get()->map(fn (JurnalMengajar $j) => [
                    $j->tanggal, $j->guru->nama, $j->pengajaran->kelas->nama, $j->pengajaran->mapel->nama, $j->materi, $j->catatan,
                ]));
        }

        $pengajaran = $semua ? collect() : $this->pengajaranAktif($user->guru)->get()->sortBy(['kelas.nama', 'mapel.urutan']);
        $tanggal = $f['tanggal'] ?? today()->toDateString();

        return view('jurnal.index', [
            'awal' => $awal,
            'rekap' => $semua ? $this->rekap($awal) : collect(),
            'jurnal' => $query->paginate(50)->withQueryString(),
            'pengajaran' => $pengajaran->mapWithKeys(fn (Pengajaran $p) => [$p->id => "{$p->kelas->nama} - {$p->mapel->nama}"]),
            'daftarGuru' => $semua ? Guru::orderBy('nama')->pluck('nama', 'id') : collect(),
            'daftarKelas' => Kelas::where('tahun_ajaran_id', TahunAjaran::aktif()?->id)->orderBy('nama')->pluck('nama', 'id'),
            'tanggal' => $tanggal,
            // Isian lama ditampilkan di formulir, supaya membuka tautan dari Beranda atau tombol Ubah langsung bisa menyunting.
            'isian' => $semua || ! isset($f['pengajaran_id']) ? null
                : JurnalMengajar::where(['guru_id' => $user->guru->id, 'pengajaran_id' => $f['pengajaran_id'], 'tanggal' => $tanggal])->first(),
        ]);
    }

    /** Menyimpan atau mengubah jurnal satu mata pelajaran di satu kelas pada satu tanggal. */
    public function store(Request $request): RedirectResponse
    {
        $guru = $request->user()->guru ?? abort(403);
        $data = $request->validate([
            'pengajaran_id' => 'required|integer',
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:'.today()->toDateString(),
            'materi' => 'required|string|max:255',
            'catatan' => 'nullable|string|max:1000',
        ]);
        $this->pengajaranAktif($guru)->whereKey($data['pengajaran_id'])->exists()
            || throw ValidationException::withMessages(['pengajaran_id' => 'Pilih kelas dan mata pelajaran yang Anda ajar tahun ini.']);

        JurnalMengajar::updateOrCreate(
            ['pengajaran_id' => $data['pengajaran_id'], 'tanggal' => $data['tanggal']],
            ['guru_id' => $guru->id, 'materi' => $data['materi'], 'catatan' => $data['catatan'] ?? null],
        );

        return redirect()->route('jurnal.index', ['bulan' => substr($data['tanggal'], 0, 7)])->with('sukses', 'Jurnal tersimpan.');
    }

    public function destroy(Request $request, JurnalMengajar $jurnal): RedirectResponse
    {
        abort_unless($jurnal->guru_id === $request->user()->guru?->id, 403);
        $jurnal->delete();

        return back()->with('sukses', 'Jurnal dihapus.');
    }

    /**
     * Per guru: pertemuan terjadwal pada hari efektif bulan itu sampai hari ini, dan berapa yang sudah berjurnal.
     * Mapel yang dua kali sehari di satu kelas dihitung satu pertemuan, sama seperti jurnalnya.
     * shortcut: memakai guru mapel saat ini; jika guru mapel berganti di tengah bulan, pertemuan sebelum pergantian ikut dihitung untuk guru baru.
     */
    private function rekap(Carbon $awal): Collection
    {
        $hari = HariLibur::hariEfektif($awal->toDateString(), min($awal->copy()->endOfMonth(), today())->toDateString());
        $perHari = Jadwal::with('pengajaran')->whereRelation('pengajaran.kelas.tahunAjaran', 'aktif', true)->get()
            ->groupBy('hari')->map(fn ($j) => $j->pluck('pengajaran')->unique('id'));
        $wajib = $hari->flatMap(fn ($t) => ($perHari[Carbon::parse($t)->dayOfWeekIso] ?? collect())
            ->map(fn (Pengajaran $p) => [$p->guru_id, "{$p->id} {$t}"]));
        $terisi = JurnalMengajar::whereIn('tanggal', $hari)->get(['pengajaran_id', 'tanggal'])
            ->map(fn (JurnalMengajar $j) => "{$j->pengajaran_id} {$j->tanggal->toDateString()}")->flip();

        return Guru::whereIn('id', $wajib->pluck(0)->unique())->orderBy('nama')->get()->map(function (Guru $g) use ($wajib, $terisi) {
            $kunci = $wajib->where(0, $g->id)->pluck(1);

            return ['guru' => $g, 'wajib' => $kunci->count(), 'terisi' => $kunci->filter(fn ($k) => isset($terisi[$k]))->count()];
        });
    }

    private function pengajaranAktif(Guru $guru)
    {
        return Pengajaran::with('kelas', 'mapel')->where('guru_id', $guru->id)->whereRelation('kelas.tahunAjaran', 'aktif', true);
    }
}
