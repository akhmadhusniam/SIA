<?php

namespace App\Http\Controllers;

use App\Models\Penerimaan;
use App\Models\Pengeluaran;
use App\Support\Excel;
use App\Support\Kas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KasController extends Controller
{
    public function index(Request $request): View|BinaryFileResponse
    {
        $f = $request->validate(['bulan' => 'nullable|date_format:Y-m', 'sumber' => ['nullable', Rule::in(Pengeluaran::SUMBER_DANA)]]);
        $awal = Carbon::createFromFormat('!Y-m', $f['bulan'] ?? today()->format('Y-m'));
        $rentang = [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()];
        $sumber = $f['sumber'] ?? null;

        $ringkasan = Kas::ringkasan(...$rentang);
        $saldoAwal = $saldo = $sumber ? $ringkasan[$sumber]['awal'] : $ringkasan->sum('awal');
        $mutasi = Kas::mutasi()->whereBetween('tanggal', $rentang)->when($sumber, fn ($q) => $q->where('sumber_dana', $sumber))
            ->orderBy('tanggal')->orderBy('urutan')->orderBy('id')->get()
            ->each(function ($m) use (&$saldo) {
                $m->tanggal = Carbon::parse($m->tanggal);
                $m->saldo = $saldo += $m->masuk - $m->keluar;
            });

        if ($request->boolean('ekspor')) {
            return Excel::unduh("buku-kas-{$awal->format('Y-m')}", ['Tanggal', 'Uraian', 'Sumber Dana', 'Masuk', 'Keluar', 'Saldo'], [
                [$awal, 'Saldo awal bulan', $sumber ?? 'Semua', 0, 0, $saldoAwal],
                ...$mutasi->map(fn ($m) => [$m->tanggal, $m->uraian, $m->sumber_dana, (int) $m->masuk, (int) $m->keluar, $m->saldo]),
            ]);
        }

        return view('kas.index', [
            'awal' => $awal,
            'ringkasan' => $ringkasan,
            'saldoAwal' => $saldoAwal,
            'mutasi' => $mutasi,
            'dibatalkan' => Penerimaan::whereNotNull('dibatalkan_at')->whereBetween('tanggal', $rentang)->orderBy('tanggal')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:'.today()->toDateString(),
            'sumber_dana' => ['required', Rule::in(Pengeluaran::SUMBER_DANA)],
            'uraian' => 'required|string|max:255',
            'jumlah' => 'required|integer|between:1,4000000000',
        ]);
        Penerimaan::create([...$data, 'dicatat_oleh' => $request->user()->id]);

        return back()->with('sukses', 'Penerimaan tercatat.');
    }

    public function batal(Request $request, Penerimaan $penerimaan): RedirectResponse
    {
        $data = $request->validate(['alasan_batal' => 'required|string|max:255']);
        $diubah = Penerimaan::whereKey($penerimaan->id)->whereNull('dibatalkan_at')
            ->update([...$data, 'dibatalkan_at' => now(), 'dibatalkan_oleh' => $request->user()->id]);

        return $diubah
            ? back()->with('sukses', 'Penerimaan dibatalkan.')
            : back()->with('gagal', 'Penerimaan ini sudah dibatalkan sebelumnya.');
    }
}
