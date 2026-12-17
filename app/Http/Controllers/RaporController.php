<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\CatatanRapor;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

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

    private function cetak(Kelas $kelas, int $semester, Collection $daftar, ?Siswa $siswa = null): View
    {
        $kelas->load('wali', 'tahunAjaran');
        $tahun = $kelas->tahunAjaran;
        $kunci = ['tahun_ajaran_id' => $tahun->id, 'semester' => $semester];
        $daftar->load([
            'nilai' => fn ($q) => $q->where($kunci),
            'absensi' => fn ($q) => $q->whereBetween('tanggal', $tahun->rentang($semester))->where('status', '!=', 'H'),
        ]);

        return view('rapor.show', [
            'siswa' => $siswa,
            'daftar' => $daftar,
            'tahun' => $tahun,
            'semester' => $semester,
            'kelas' => $kelas,
            'mapel' => Mapel::orderBy('urutan')->get(),
            'mapelKelas' => $kelas->pengajaran()->pluck('mapel_id'),
            'catatan' => CatatanRapor::whereIn('siswa_id', $daftar->modelKeys())->where($kunci)->pluck('catatan', 'siswa_id'),
        ]);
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
        $data = $request->validate(['catatan' => 'required|string|max:1000']);
        CatatanRapor::updateOrCreate(
            ['siswa_id' => $siswa->id, 'tahun_ajaran_id' => $tahunAjaran->id, 'semester' => $semester],
            $data,
        );

        return back()->with('sukses', 'Catatan wali kelas tersimpan.');
    }
}
