<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\CatatanRapor;
use App\Models\Kelas;
use App\Models\Kokurikuler;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Support\Excel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RaporController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['kelas_id' => 'nullable|integer']);
        // Rapor hanya untuk wali kelas, bukan semua guru yang mengajar di kelas itu.
        $daftarKelas = Kelas::untuk($request->user())
            ->when($request->user()->role === Role::Guru, fn ($q) => $q->where('wali_guru_id', $request->user()->guru->id))->get();
        $kelas = isset($f['kelas_id']) ? $daftarKelas->firstWhere('id', $f['kelas_id']) : $daftarKelas->first();
        abort_if(isset($f['kelas_id']) && ! $kelas, 403);
        $kelas?->load(['siswa.nilai' => fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)]);
        $mapelIds = $kelas?->pengajaran()->pluck('mapel_id');

        return view('rapor.index', compact('daftarKelas', 'kelas', 'mapelIds'));
    }

    public function show(Siswa $siswa, TahunAjaran $tahunAjaran, int $semester): View
    {
        Gate::authorize('lihat-rapor', [$siswa, $tahunAjaran, $semester]);
        $kelas = $siswa->kelasPada($tahunAjaran) ?? abort(404);

        return $this->cetak($kelas, $semester, new Collection([$siswa]), $siswa);
    }

    /** Rapor semua siswa di satu kelas, satu siswa per halaman cetak. */
    public function kelas(Kelas $kelas, int $semester): View
    {
        Gate::authorize('lihat-rapor-kelas', $kelas);
        abort_if($kelas->siswa->isEmpty(), 404);

        return $this->cetak($kelas, $semester, $kelas->siswa);
    }

    /** Rekap nilai akhir semua mapel dan ketidakhadiran satu kelas. */
    public function leger(Request $request, Kelas $kelas, int $semester): View|BinaryFileResponse
    {
        Gate::authorize('lihat-rapor-kelas', $kelas);
        ['mapelKelas' => $mapelKelas] = $this->muat($kelas, $semester, $kelas->siswa);
        $mapel = Mapel::whereIn('id', $mapelKelas)->orderBy('urutan')->get();
        $baris = $kelas->siswa->map(function (Siswa $s) use ($mapel) {
            $nilai = $s->nilai->keyBy('mapel_id');
            $akhir = $mapel->mapWithKeys(fn (Mapel $m) => [$m->id => $nilai->get($m->id)?->akhir]);
            $lengkap = $akhir->filter(fn ($n) => $n !== null);
            $absen = $s->absensi->countBy('status');

            return ['nis' => $s->nis, 'nama' => $s->nama, 'nilai' => $akhir->all(), 'jumlah' => $lengkap->sum(),
                'rata' => $lengkap->isEmpty() ? null : round($lengkap->avg(), 1), 'S' => $absen['S'] ?? 0, 'I' => $absen['I'] ?? 0, 'A' => $absen['A'] ?? 0];
        });

        if ($request->boolean('ekspor')) {
            return Excel::unduh("leger-{$kelas->nama}-semester-{$semester}", ['No', 'NIS', 'Nama', ...$mapel->pluck('kode'), 'Jumlah', 'Rata-rata', 'Sakit', 'Izin', 'Tanpa Keterangan'],
                $baris->values()->map(fn ($b, $i) => [$i + 1, $b['nis'], $b['nama'], ...array_values($b['nilai']), $b['jumlah'], $b['rata'], $b['S'], $b['I'], $b['A']]));
        }

        return view('rapor.leger', compact('kelas', 'semester', 'mapel', 'baris'));
    }

    private function cetak(Kelas $kelas, int $semester, Collection $daftar, ?Siswa $siswa = null): View
    {
        return view('rapor.show', [
            ...$this->muat($kelas, $semester, $daftar),
            'siswa' => $siswa,
            'daftar' => $daftar,
            'tahun' => $kelas->tahunAjaran,
            'semester' => $semester,
            'kelas' => $kelas,
            'mapel' => Mapel::orderBy('urutan')->get(),
        ]);
    }

    /** Memuat nilai, ketidakhadiran, dan catatan rapor satu semester untuk siswa yang diberikan. */
    private function muat(Kelas $kelas, int $semester, Collection $daftar): array
    {
        $kelas->load('wali', 'tahunAjaran');
        $tahun = $kelas->tahunAjaran;
        $kunci = ['tahun_ajaran_id' => $tahun->id, 'semester' => $semester];
        $daftar->load([
            'nilai' => fn ($q) => $q->where($kunci),
            'absensi' => fn ($q) => $q->whereBetween('tanggal', $tahun->rentang($semester))->where('status', '!=', 'H'),
        ]);

        return [
            'mapelKelas' => $kelas->pengajaran()->pluck('mapel_id'),
            'catatan' => CatatanRapor::whereIn('siswa_id', $daftar->modelKeys())->where($kunci)->get()->keyBy('siswa_id'),
            'kokurikuler' => Kokurikuler::where(['kelas_id' => $kelas->id, 'semester' => $semester])->orderBy('id')
                ->with(['nilai' => fn ($q) => $q->whereIn('siswa_id', $daftar->modelKeys())])->get(),
        ];
    }

    public function terbit(Request $request, Kelas $kelas, int $semester): RedirectResponse
    {
        Gate::authorize('terbitkan-rapor', [$kelas, $semester]);
        $request->validate(['terbit' => 'required|boolean']);
        $terbit = $request->boolean('terbit');
        $kelas->update(["rapor_terbit_{$semester}" => $terbit ? now() : null]);

        return back()->with('sukses', "Rapor {$kelas->nama} semester {$semester} ".($terbit ? 'diterbitkan.' : 'ditarik kembali.'));
    }

    public function catatan(Request $request, Siswa $siswa, TahunAjaran $tahunAjaran, int $semester): RedirectResponse
    {
        Gate::authorize('isi-catatan', [$siswa, $tahunAjaran, $semester]);
        $data = $request->validate([
            'catatan' => 'required|string|max:1000',
            'ekstrakurikuler' => 'nullable|string|max:500',
            'naik' => 'nullable|boolean',
        ]);
        // Keputusan kenaikan hanya ada di rapor semester 2 kelas 1-5; kelas 6 diluluskan dari halaman kelas.
        $data['naik'] = $semester === 2 && ($siswa->kelasPada($tahunAjaran)?->tingkat ?? 6) < 6 ? $data['naik'] ?? null : null;
        CatatanRapor::updateOrCreate(
            ['siswa_id' => $siswa->id, 'tahun_ajaran_id' => $tahunAjaran->id, 'semester' => $semester],
            $data,
        );

        return back()->with('sukses', 'Catatan wali kelas tersimpan.');
    }
}
