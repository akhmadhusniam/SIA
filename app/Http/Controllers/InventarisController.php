<?php

namespace App\Http\Controllers;

use App\Models\Inventaris;
use App\Support\Excel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InventarisController extends Controller
{
    public function index(Request $request): View|BinaryFileResponse
    {
        $f = $request->validate(['q' => 'nullable|string|max:100', 'kondisi' => 'nullable|in:rusak']);
        $query = Inventaris::query()
            ->when($f['q'] ?? null, fn ($w, $q) => $w->where(fn ($x) => $x->where('nama', 'like', "%{$q}%")->orWhere('kode', 'like', "{$q}%")->orWhere('lokasi', 'like', "%{$q}%")))
            ->when($f['kondisi'] ?? null, fn ($w) => $w->whereRaw('rusak_ringan + rusak_berat > 0'))
            ->orderBy('lokasi')->orderBy('nama');

        if ($request->boolean('ekspor')) {
            $judul = ['Kode', 'Nama Barang', 'Lokasi', 'Baik', 'Rusak Ringan', 'Rusak Berat', 'Jumlah', 'Tahun Perolehan', 'Sumber Dana'];

            return Excel::unduh('inventaris', $judul, $query->get()->map(fn (Inventaris $i) => [
                $i->kode, $i->nama, $i->lokasi, $i->baik, $i->rusak_ringan, $i->rusak_berat, $i->baik + $i->rusak_ringan + $i->rusak_berat, $i->tahun_perolehan, $i->sumber_dana,
            ]));
        }

        return view('inventaris.index', ['daftar' => $query->paginate(25)->withQueryString()]);
    }

    public function create(): View
    {
        return view('inventaris.form', ['barang' => null]);
    }

    public function edit(Inventaris $inventaris): View
    {
        return view('inventaris.form', ['barang' => $inventaris]);
    }

    public function store(Request $request): RedirectResponse
    {
        Inventaris::create($this->validasi($request));

        return redirect()->route('inventaris.index')->with('sukses', 'Barang ditambahkan.');
    }

    public function update(Request $request, Inventaris $inventaris): RedirectResponse
    {
        $inventaris->update($this->validasi($request, $inventaris));

        return redirect()->route('inventaris.index')->with('sukses', 'Barang diperbarui.');
    }

    public function destroy(Inventaris $inventaris): RedirectResponse
    {
        $inventaris->delete();

        return back()->with('sukses', 'Barang dihapus.');
    }

    private function validasi(Request $request, ?Inventaris $barang = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('inventaris')->ignore($barang)],
            'nama' => 'required|string|max:255',
            'lokasi' => 'required|string|max:100',
            'baik' => 'required|integer|between:0,1000000',
            'rusak_ringan' => 'required|integer|between:0,1000000',
            'rusak_berat' => 'required|integer|between:0,1000000',
            'tahun_perolehan' => 'nullable|integer|between:1900,'.now()->year,
            'sumber_dana' => 'nullable|string|max:50',
        ]);
    }
}
