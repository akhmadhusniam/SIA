<?php

namespace App\Http\Controllers;

use App\Models\Pengeluaran;
use App\Support\Excel;
use App\Support\Kas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PengeluaranController extends Controller
{
    public function index(Request $request): View|BinaryFileResponse
    {
        $f = $request->validate([
            'dari' => 'nullable|date_format:Y-m-d',
            'sampai' => 'nullable|date_format:Y-m-d',
            'sumber' => ['nullable', Rule::in(Pengeluaran::SUMBER_DANA)],
        ]);
        $dari = $f['dari'] ?? today()->startOfMonth()->toDateString();
        $sampai = $f['sampai'] ?? today()->toDateString();
        $query = Pengeluaran::whereBetween('tanggal', [$dari, $sampai])->when($f['sumber'] ?? null, fn ($q, $s) => $q->where('sumber_dana', $s));

        if ($request->boolean('ekspor')) {
            // Yang dibatalkan di kolom terpisah, supaya kolom Jumlah aman dijumlahkan.
            $judul = ['Tanggal', 'Kategori', 'Sumber Dana', 'Dibayar Dari', 'Uraian', 'Penerima', 'Petugas', 'Jumlah', 'Jumlah Dibatalkan', 'Alasan Batal'];

            return Excel::unduh("pengeluaran-{$dari}-{$sampai}", $judul, $query->with('petugas')->orderBy('tanggal')->orderBy('id')->get()->map(fn (Pengeluaran $p) => [
                $p->tanggal, $p->kategori, $p->sumber_dana, Kas::TEMPAT[Kas::tempat($p->metode, $p->sumber_dana)], $p->uraian, $p->penerima, $p->petugas->name,
                $p->dibatalkan_at ? 0 : $p->jumlah, $p->dibatalkan_at ? $p->jumlah : 0, $p->alasan_batal,
            ]));
        }

        return view('pengeluaran.index', [
            'dari' => $dari,
            'sampai' => $sampai,
            'perKategori' => (clone $query)->whereNull('dibatalkan_at')->toBase()
                ->selectRaw('kategori, sum(jumlah) as n')->groupBy('kategori')->orderByDesc('n')->pluck('n', 'kategori'),
            'pengeluaran' => $query->with('petugas')->orderByDesc('tanggal')->orderByDesc('id')->paginate(50)->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:'.today()->toDateString(),
            'kategori' => ['required', Rule::in(Pengeluaran::KATEGORI)],
            'sumber_dana' => ['required', Rule::in(Pengeluaran::SUMBER_DANA)],
            'metode' => ['required', Rule::in(array_keys(Kas::METODE))],
            'uraian' => 'required|string|max:255',
            'penerima' => 'nullable|string|max:255',
            'jumlah' => 'required|integer|between:1,4000000000',
        ]);
        Kas::kurangi($data['sumber_dana'], $data['metode'], $data['tanggal'], fn () => Pengeluaran::create([...$data, 'dicatat_oleh' => $request->user()->id]));

        return back()->with('sukses', 'Pengeluaran tercatat.');
    }

    public function batal(Request $request, Pengeluaran $pengeluaran): RedirectResponse
    {
        $data = $request->validate(['alasan_batal' => 'required|string|max:255']);
        $diubah = Pengeluaran::whereKey($pengeluaran->id)->whereNull('dibatalkan_at')
            ->update([...$data, 'dibatalkan_at' => now(), 'dibatalkan_oleh' => $request->user()->id]);

        return $diubah
            ? back()->with('sukses', 'Pengeluaran dibatalkan.')
            : back()->with('gagal', 'Pengeluaran ini sudah dibatalkan sebelumnya.');
    }
}
