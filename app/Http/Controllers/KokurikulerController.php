<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Kelas;
use App\Models\Kokurikuler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KokurikulerController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['kelas_id' => 'nullable|integer']);
        // Seperti rapor: guru hanya melihat kelas yang ia walikan.
        $daftarKelas = Kelas::untuk($request->user())
            ->when($request->user()->role === Role::Guru, fn ($q) => $q->where('wali_guru_id', $request->user()->guru->id))->get();
        $kelas = isset($f['kelas_id']) ? $daftarKelas->firstWhere('id', $f['kelas_id']) : $daftarKelas->first();
        abort_if(isset($f['kelas_id']) && ! $kelas, 403);

        return view('kokurikuler.index', [
            'daftarKelas' => $daftarKelas,
            'kelas' => $kelas,
            'kegiatan' => $kelas ? Kokurikuler::where('kelas_id', $kelas->id)->withCount('nilai')->orderBy('semester')->orderBy('id')->get() : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['kelas_id' => 'required|integer|exists:kelas,id', 'semester' => 'required|in:1,2', ...$this->aturan()]);
        Gate::authorize('kelola-kokurikuler', [Kelas::findOrFail($data['kelas_id']), (int) $data['semester']]);
        $kegiatan = Kokurikuler::create($data);

        return redirect()->route('kokurikuler.show', $kegiatan)->with('sukses', 'Kegiatan dibuat. Isi penilaian siswa di bawah.');
    }

    public function show(Kokurikuler $kokurikuler): View
    {
        Gate::authorize('lihat-rapor-kelas', $kokurikuler->kelas);
        $kokurikuler->kelas->load('tahunAjaran', 'siswa');

        return view('kokurikuler.show', [
            'kegiatan' => $kokurikuler,
            'nilai' => $kokurikuler->nilai()->get()->keyBy('siswa_id'),
            'bisaUbah' => Gate::allows('kelola-kokurikuler', [$kokurikuler->kelas, $kokurikuler->semester]),
        ]);
    }

    public function update(Request $request, Kokurikuler $kokurikuler): RedirectResponse
    {
        Gate::authorize('kelola-kokurikuler', [$kokurikuler->kelas, $kokurikuler->semester]);
        $kokurikuler->update($request->validate($this->aturan()));

        return back()->with('sukses', 'Kegiatan diperbarui.');
    }

    public function nilai(Request $request, Kokurikuler $kokurikuler): RedirectResponse
    {
        Gate::authorize('kelola-kokurikuler', [$kokurikuler->kelas, $kokurikuler->semester]);
        $data = $request->validate([
            'nilai' => 'required|array',
            'nilai.*.capaian' => 'nullable|array',
            'nilai.*.capaian.*' => ['nullable', Rule::in(array_keys(Kokurikuler::PREDIKAT))],
            'nilai.*.catatan' => 'nullable|string|max:500',
        ]);

        // Iterasi dari anggota kelas, bukan dari input, supaya id siswa kelas lain diabaikan.
        $siswaIds = $kokurikuler->kelas->siswa()->pluck('siswa.id')->filter(fn ($id) => isset($data['nilai'][$id]));
        DB::transaction(fn () => $siswaIds->each(fn ($id) => $kokurikuler->nilai()->updateOrCreate(['siswa_id' => $id], [
            'capaian' => array_filter(array_intersect_key($data['nilai'][$id]['capaian'] ?? [], array_flip($kokurikuler->dimensi))),
            'catatan' => $data['nilai'][$id]['catatan'] ?? null,
        ])));

        return back()->with('sukses', "Penilaian tersimpan untuk {$siswaIds->count()} siswa.");
    }

    public function destroy(Kokurikuler $kokurikuler): RedirectResponse
    {
        Gate::authorize('kelola-kokurikuler', [$kokurikuler->kelas, $kokurikuler->semester]);
        $kokurikuler->delete();

        return redirect()->route('kokurikuler.index', ['kelas_id' => $kokurikuler->kelas_id])->with('sukses', 'Kegiatan dan penilaiannya dihapus.');
    }

    private function aturan(): array
    {
        return [
            'judul' => 'required|string|max:150',
            'deskripsi' => 'required|string|max:1000',
            'dimensi' => 'required|array|min:1',
            'dimensi.*' => ['distinct', Rule::in(array_keys(Kokurikuler::DIMENSI))],
        ];
    }
}
