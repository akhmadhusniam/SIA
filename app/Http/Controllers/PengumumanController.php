<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengumumanController extends Controller
{
    public function index(?Pengumuman $pengumuman = null): View
    {
        return view('pengumuman.index', [
            'daftar' => Pengumuman::latest()->latest('id')->paginate(25),
            'pengumuman' => $pengumuman?->exists ? $pengumuman : null,
        ]);
    }

    public function edit(Pengumuman $pengumuman): View
    {
        return $this->index($pengumuman);
    }

    public function store(Request $request): RedirectResponse
    {
        Pengumuman::create($this->validasi($request));

        return redirect()->route('pengumuman.index')->with('sukses', 'Pengumuman diterbitkan.');
    }

    public function update(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        $pengumuman->update($this->validasi($request));

        return redirect()->route('pengumuman.index')->with('sukses', 'Pengumuman diperbarui.');
    }

    public function destroy(Pengumuman $pengumuman): RedirectResponse
    {
        $pengumuman->delete();

        return redirect()->route('pengumuman.index')->with('sukses', 'Pengumuman dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate(['judul' => 'required|string|max:150', 'isi' => 'required|string|max:2000']);
    }
}
