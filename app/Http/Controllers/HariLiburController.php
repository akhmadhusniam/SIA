<?php

namespace App\Http\Controllers;

use App\Models\HariLibur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HariLiburController extends Controller
{
    public function index(): View
    {
        return view('hari-libur.index', ['daftar' => HariLibur::orderByDesc('mulai')->paginate(25)]);
    }

    public function store(Request $request): RedirectResponse
    {
        HariLibur::create($request->validate([
            'mulai' => 'required|date_format:Y-m-d',
            'selesai' => 'required|date_format:Y-m-d|after_or_equal:mulai',
            'keterangan' => 'required|string|max:150',
        ]));

        return back()->with('sukses', 'Hari libur dicatat.');
    }

    public function destroy(HariLibur $hariLibur): RedirectResponse
    {
        $hariLibur->delete();

        return back()->with('sukses', 'Hari libur dihapus.');
    }
}
