<?php

namespace App\Http\Controllers;

use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TahunAjaranController extends Controller
{
    public function index(): View
    {
        return view('tahun-ajaran.index', ['daftar' => TahunAjaran::orderByDesc('tahun_mulai')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        TahunAjaran::create($request->validate(['tahun_mulai' => 'required|integer|between:2000,2100|unique:tahun_ajaran']));

        return back()->with('sukses', 'Tahun ajaran ditambahkan.');
    }

    public function aktifkan(Request $request, TahunAjaran $tahunAjaran): RedirectResponse
    {
        $data = $request->validate(['semester' => 'required|integer|in:1,2']);
        $tahunAjaran->aktifkan((int) $data['semester']);

        return back()->with('sukses', "Tahun ajaran {$tahunAjaran->nama} semester {$data['semester']} sekarang aktif.");
    }

    public function destroy(TahunAjaran $tahunAjaran): RedirectResponse
    {
        $tahunAjaran->delete();

        return back()->with('sukses', 'Tahun ajaran dihapus.');
    }
}
