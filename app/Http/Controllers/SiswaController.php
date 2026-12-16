<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Support\Excel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SiswaController extends Controller
{
    public function index(Request $request): View|BinaryFileResponse
    {
        $f = $request->validate(['q' => 'nullable|string|max:100', 'status' => ['nullable', Rule::in(array_keys(Siswa::STATUS))]]);

        $query = Siswa::with(['user', 'kelas' => fn ($q) => $q->whereRelation('tahunAjaran', 'aktif', true)])
            ->cari($f['q'] ?? null)
            ->where('status', $f['status'] ?? 'aktif')
            ->orderBy('nama');

        if ($request->boolean('ekspor')) {
            return Excel::unduh('siswa', [...ImporSiswaController::KOLOM, 'Status'], $query->get()->map(fn (Siswa $s) => [
                $s->nis, $s->nisn, $s->nama, $s->jenis_kelamin, $s->tempat_lahir, $s->tanggal_lahir, $s->alamat,
                $s->nama_wali, $s->telepon_wali, $s->kelas->first()?->nama, Siswa::STATUS[$s->status],
            ]));
        }

        return view('siswa.index', ['siswa' => $query->paginate(25)->withQueryString()]);
    }

    public function create(): View
    {
        return view('siswa.form', ['siswa' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Siswa::create($this->validasi($request));

        return redirect()->route('siswa.index')->with('sukses', 'Siswa ditambahkan.');
    }

    public function edit(Siswa $siswa): View
    {
        return view('siswa.form', compact('siswa'));
    }

    public function update(Request $request, Siswa $siswa): RedirectResponse
    {
        $siswa->update($this->validasi($request, $siswa));

        return redirect()->route('siswa.index')->with('sukses', 'Data siswa diperbarui.');
    }

    public function destroy(Siswa $siswa): RedirectResponse
    {
        $siswa->hapusBesertaAkun();

        return back()->with('sukses', 'Siswa dihapus.');
    }

    private function validasi(Request $request, ?Siswa $siswa = null): array
    {
        return $request->validate(self::aturan($siswa));
    }

    /** Dipakai juga oleh impor Excel. */
    public static function aturan(?Siswa $siswa = null): array
    {
        return [
            // NIS menjadi username, jadi juga tidak boleh sama dengan akun lain.
            'nis' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('siswa')->ignore($siswa), Rule::unique('users', 'username')->ignore($siswa?->user_id)],
            'nisn' => ['nullable', 'digits:10', Rule::unique('siswa')->ignore($siswa)],
            'nama' => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir' => 'required|string|max:255',
            'tanggal_lahir' => 'required|date_format:Y-m-d|before_or_equal:'.today()->toDateString(),
            'alamat' => 'required|string|max:500',
            'nama_wali' => 'required|string|max:255',
            'telepon_wali' => 'nullable|string|max:20',
            'status' => ['required', Rule::in(array_keys(Siswa::STATUS))],
        ];
    }
}
