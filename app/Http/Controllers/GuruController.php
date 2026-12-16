<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GuruController extends Controller
{
    public function index(): View
    {
        return view('guru.index', ['guru' => Guru::with('user')->orderByDesc('aktif')->orderBy('nama')->get()]);
    }

    public function create(): View
    {
        return view('guru.form', ['guru' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Guru::create($this->validasi($request));

        return redirect()->route('guru.index')->with('sukses', 'Guru ditambahkan.');
    }

    public function edit(Guru $guru): View
    {
        return view('guru.form', compact('guru'));
    }

    public function update(Request $request, Guru $guru): RedirectResponse
    {
        $guru->update($this->validasi($request, $guru));

        return redirect()->route('guru.index')->with('sukses', 'Data guru diperbarui.');
    }

    public function destroy(Guru $guru): RedirectResponse
    {
        $guru->hapusBesertaAkun();

        return back()->with('sukses', 'Guru dihapus.');
    }

    private function validasi(Request $request, ?Guru $guru = null): array
    {
        return $request->validate([
            'nip' => ['nullable', 'string', 'max:30', 'alpha_dash', Rule::unique('guru')->ignore($guru), Rule::unique('users', 'username')->ignore($guru?->user_id)],
            'nama' => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            'telepon' => 'nullable|string|max:20',
            'aktif' => 'required|boolean',
        ]);
    }
}
