<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Support\Excel;
use App\Support\Kas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PembayaranController extends Controller
{
    public function index(Request $request): View|BinaryFileResponse
    {
        $f = $request->validate(['dari' => 'nullable|date_format:Y-m-d', 'sampai' => 'nullable|date_format:Y-m-d']);
        $dari = $f['dari'] ?? today()->startOfMonth()->toDateString();
        $sampai = $f['sampai'] ?? today()->toDateString();
        $query = Pembayaran::whereBetween('tanggal', [$dari, $sampai]);

        if ($request->boolean('ekspor')) {
            // Yang dibatalkan di kolom terpisah, supaya kolom Jumlah aman dijumlahkan.
            $judul = ['Nomor', 'Tanggal', 'NIS', 'Nama', 'Jenis', 'Periode', 'Metode', 'Petugas', 'Jumlah', 'Jumlah Dibatalkan', 'Alasan Batal'];

            return Excel::unduh("pembayaran-{$dari}-{$sampai}", $judul, $query->with('tagihan.siswa', 'petugas')->orderBy('tanggal')->orderBy('id')->get()->map(fn (Pembayaran $p) => [
                $p->nomor, $p->tanggal, $p->tagihan->siswa->nis, $p->tagihan->siswa->nama, $p->tagihan->jenis, $p->tagihan->periode, $p->metode, $p->petugas->name,
                $p->dibatalkan_at ? 0 : $p->jumlah, $p->dibatalkan_at ? $p->jumlah : 0, $p->alasan_batal,
            ]));
        }

        return view('pembayaran.index', [
            'dari' => $dari,
            'sampai' => $sampai,
            'total' => (clone $query)->whereNull('dibatalkan_at')->toBase()
                ->selectRaw('metode, sum(jumlah) as n')->groupBy('metode')->pluck('n', 'metode'),
            'pembayaran' => $query->with('tagihan.siswa', 'petugas')->orderByDesc('tanggal')->orderByDesc('id')->paginate(50)->withQueryString(),
        ]);
    }

    public function store(Request $request, Tagihan $tagihan): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:'.today()->toDateString(),
            'jumlah' => 'required|integer|min:1',
            'metode' => 'required|in:tunai,transfer',
        ]);

        $pembayaran = DB::transaction(function () use ($tagihan, $data, $request) {
            $terkunci = Tagihan::kunci($tagihan->id);
            if ($data['jumlah'] > $terkunci->sisa) {
                throw ValidationException::withMessages(['jumlah' => 'Jumlah melebihi sisa tagihan (Rp '.number_format($terkunci->sisa, 0, ',', '.').').']);
            }

            return $terkunci->pembayaran()->create([...$data, 'dicatat_oleh' => $request->user()->id]);
        });

        return back()->with('sukses', "Pembayaran {$pembayaran->nomor} tercatat.");
    }

    public function batal(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        $data = $request->validate(['alasan_batal' => 'required|string|max:255']);
        $diubah = Kas::kurangi(Kas::DANA_SISWA, $pembayaran->metode, $pembayaran->tanggal->toDateString(), fn () => Pembayaran::whereKey($pembayaran->id)->whereNull('dibatalkan_at')
            ->update([...$data, 'dibatalkan_at' => now(), 'dibatalkan_oleh' => $request->user()->id]));

        return $diubah
            ? back()->with('sukses', "Pembayaran {$pembayaran->nomor} dibatalkan.")
            : back()->with('gagal', 'Pembayaran ini sudah dibatalkan sebelumnya.');
    }

    public function kuitansi(Pembayaran $pembayaran): View
    {
        $pembayaran->load('tagihan.siswa', 'petugas');
        Gate::authorize('lihat-kuitansi', $pembayaran);

        return view('pembayaran.kuitansi', compact('pembayaran'));
    }
}
