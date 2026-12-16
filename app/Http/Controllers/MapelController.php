<?php

namespace App\Http\Controllers;

use App\Models\Mapel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MapelController extends Controller
{
    public function index(?Mapel $mapel = null): View
    {
        return view('mapel.index', [
            'daftar' => Mapel::orderBy('urutan')->orderBy('nama')->get(),
            'mapel' => $mapel?->exists ? $mapel : null,
        ]);
    }

    public function edit(Mapel $mapel): View
    {
        return $this->index($mapel);
    }

    public function store(Request $request): RedirectResponse
    {
        Mapel::create($this->validasi($request));

        return redirect()->route('mapel.index')->with('sukses', 'Mata pelajaran ditambahkan.');
    }

    public function update(Request $request, Mapel $mapel): RedirectResponse
    {
        $mapel->update($this->validasi($request, $mapel));

        return redirect()->route('mapel.index')->with('sukses', 'Mata pelajaran diperbarui.');
    }

    public function destroy(Mapel $mapel): RedirectResponse
    {
        $mapel->delete();

        return redirect()->route('mapel.index')->with('sukses', 'Mata pelajaran dihapus.');
    }

    private function validasi(Request $request, ?Mapel $mapel = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:10', Rule::unique('mapel')->ignore($mapel)],
            'nama' => 'required|string|max:255',
            'kkm' => 'required|integer|between:0,100',
            'urutan' => 'required|integer|between:1,99',
        ]);
    }
}
