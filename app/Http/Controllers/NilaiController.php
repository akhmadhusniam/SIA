<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\Pengajaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NilaiController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['kelas_id' => 'nullable|integer']);
        $daftarKelas = Kelas::untuk($request->user())->get();
        $kelas = isset($f['kelas_id']) ? $daftarKelas->firstWhere('id', $f['kelas_id']) : $daftarKelas->first();
        abort_if(isset($f['kelas_id']) && ! $kelas, 403);

        return view('nilai.index', [
            'daftarKelas' => $daftarKelas,
            'kelas' => $kelas,
            'pengajaran' => $kelas ? $kelas->pengajaran()->with('mapel', 'guru')
                ->when($request->user()->role === Role::Guru, fn ($q) => $q->where('guru_id', $request->user()->guru->id))
                ->get()->sortBy('mapel.urutan') : collect(),
        ]);
    }

    public function edit(Request $request, Pengajaran $pengajaran, int $semester): View
    {
        abort_unless($request->user()->lihatSemua() || $pengajaran->guru_id === $request->user()->guru?->id, 403);
        $pengajaran->load('mapel', 'guru', 'kelas.tahunAjaran');
        $pengajaran->kelas->load(['siswa.nilai' => fn ($q) => $q->where([
            'mapel_id' => $pengajaran->mapel_id,
            'tahun_ajaran_id' => $pengajaran->kelas->tahun_ajaran_id,
            'semester' => $semester,
        ])]);

        return view('nilai.edit', compact('pengajaran', 'semester'));
    }

    public function update(Request $request, Pengajaran $pengajaran, int $semester): RedirectResponse
    {
        Gate::authorize('isi-nilai', [$pengajaran, $semester]);
        $data = $request->validate([
            'nilai' => 'required|array',
            'nilai.*.harian' => 'nullable|numeric|between:0,100',
            'nilai.*.sts' => 'nullable|numeric|between:0,100',
            'nilai.*.sas' => 'nullable|numeric|between:0,100',
            'nilai.*.capaian' => 'nullable|string|max:500',
        ]);

        // Iterasi dari anggota kelas, bukan dari input, supaya id siswa kelas lain diabaikan.
        $baris = $pengajaran->kelas->siswa()->pluck('siswa.id')->filter(fn ($id) => isset($data['nilai'][$id]))->map(fn ($id) => [
            'siswa_id' => $id,
            'mapel_id' => $pengajaran->mapel_id,
            'tahun_ajaran_id' => $pengajaran->kelas->tahun_ajaran_id,
            'semester' => $semester,
            'harian' => $data['nilai'][$id]['harian'] ?? null,
            'sts' => $data['nilai'][$id]['sts'] ?? null,
            'sas' => $data['nilai'][$id]['sas'] ?? null,
            'capaian' => $data['nilai'][$id]['capaian'] ?? null,
        ]);
        Nilai::upsert($baris->values()->all(), ['siswa_id', 'tahun_ajaran_id', 'semester', 'mapel_id'], ['harian', 'sts', 'sas', 'capaian']);

        return back()->with('sukses', "Nilai tersimpan untuk {$baris->count()} siswa.");
    }
}
