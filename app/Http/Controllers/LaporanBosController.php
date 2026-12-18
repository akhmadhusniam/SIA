<?php

namespace App\Http\Controllers;

use App\Models\Penerimaan;
use App\Models\Pengeluaran;
use App\Support\Excel;
use App\Support\Kas;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Penggunaan dana BOS per komponen. Tahun anggaran BOS mengikuti tahun kalender, jadi bawaannya 1 Januari sampai hari ini. */
class LaporanBosController extends Controller
{
    public function __invoke(Request $request): View|BinaryFileResponse
    {
        $f = $request->validate(['dari' => 'nullable|date_format:Y-m-d', 'sampai' => 'nullable|date_format:Y-m-d|after_or_equal:dari']);
        $dari = $f['dari'] ?? today()->startOfYear()->toDateString();
        $sampai = $f['sampai'] ?? today()->toDateString();
        $belanja = Pengeluaran::where('sumber_dana', 'BOS')->whereNull('dibatalkan_at')->whereBetween('tanggal', [$dari, $sampai]);

        if ($request->boolean('ekspor')) {
            return Excel::unduh("laporan-bos-{$dari}-{$sampai}", ['Tanggal', 'Komponen', 'Kategori', 'Uraian', 'Penerima', 'Dibayar Dari', 'Jumlah'],
                $belanja->orderBy('tanggal')->orderBy('id')->get()->map(fn (Pengeluaran $p) => [
                    $p->tanggal, $p->komponen_bos ?? 'Belum ada komponen', $p->kategori, $p->uraian, $p->penerima, Kas::TEMPAT[Kas::tempat($p->metode, 'BOS')], $p->jumlah,
                ]));
        }

        $total = (clone $belanja)->toBase()->selectRaw('komponen_bos, count(*) as n, sum(jumlah) as jumlah')->groupBy('komponen_bos')->get()->keyBy('komponen_bos');

        return view('laporan-bos.index', [
            'dari' => $dari,
            'sampai' => $sampai,
            'saldo' => Kas::ringkasan($dari, $sampai)['BOS'],
            'penerimaan' => Penerimaan::where('sumber_dana', 'BOS')->whereNull('dibatalkan_at')->whereBetween('tanggal', [$dari, $sampai])->orderBy('tanggal')->get(),
            // Semua komponen tetap tampil, juga yang belum terpakai; null = tercatat sebelum ada komponen.
            'perKomponen' => collect([...Pengeluaran::KOMPONEN_BOS, null])->mapWithKeys(fn ($k) => [$k ?? '' => ['n' => (int) $total->get($k ?? '')?->n, 'jumlah' => (int) $total->get($k ?? '')?->jumlah]])
                ->filter(fn ($r, $k) => $k !== '' || $r['n'] > 0),
            'tanpaKomponen' => (clone $belanja)->whereNull('komponen_bos')->orderBy('tanggal')->get(),
        ]);
    }
}
