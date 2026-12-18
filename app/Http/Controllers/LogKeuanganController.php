<?php

namespace App\Http\Controllers;

use App\Support\Excel;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Siapa mengerjakan apa dan kapan. Transaksi kas tidak pernah diubah atau dihapus, jadi jejaknya dibaca dari kolom pencatat
 * dan pembatalnya; perubahan lain dicatat di tabel log_keuangan.
 */
class LogKeuanganController extends Controller
{
    public function __invoke(Request $request): View|BinaryFileResponse
    {
        $f = $request->validate(['bulan' => 'nullable|date_format:Y-m']);
        $awal = Carbon::createFromFormat('!Y-m', $f['bulan'] ?? today()->format('Y-m'));
        $query = DB::query()->fromSub(self::gabungan(), 'log')->leftJoin('users', 'users.id', '=', 'log.user_id')
            ->whereBetween('waktu', [$awal, $awal->copy()->endOfMonth()])
            ->select('log.*', 'users.name as petugas')->orderByDesc('waktu')->orderByDesc('urutan');

        if ($request->boolean('ekspor')) {
            return Excel::unduh("log-keuangan-{$awal->format('Y-m')}", ['Waktu', 'Petugas', 'Aksi', 'Uraian', 'Jumlah'],
                $query->get()->map(fn ($l) => [Carbon::parse($l->waktu)->format('d/m/Y H:i'), $l->petugas, $l->aksi, $l->uraian, $l->jumlah === null ? '' : (int) $l->jumlah]));
        }

        return view('log-keuangan.index', ['awal' => $awal, 'log' => $query->paginate(50)->withQueryString()]);
    }

    private static function gabungan(): Builder
    {
        $kolom = fn (string $tabel, string $aksi, string $uraian, bool $batal) => DB::table($tabel)
            ->when($batal, fn ($q) => $q->whereNotNull("{$tabel}.dibatalkan_at"))
            ->selectRaw($batal
                ? "{$tabel}.dibatalkan_at as waktu, {$tabel}.dibatalkan_oleh as user_id, ? as aksi, concat({$uraian}, ', alasan: ', {$tabel}.alasan_batal) as uraian, {$tabel}.jumlah, {$tabel}.id as urutan"
                : "{$tabel}.created_at, {$tabel}.dicatat_oleh, ?, {$uraian}, {$tabel}.jumlah, {$tabel}.id", [$aksi]);

        $tanggal = fn (string $tabel) => "date_format({$tabel}.tanggal, '%d/%m/%Y')";
        $bayar = fn (bool $batal) => $kolom('pembayaran', $batal ? 'Pembayaran dibatalkan' : 'Pembayaran dicatat',
            "concat('KW/', year(pembayaran.created_at), '/', lpad(pembayaran.id, 6, '0'), ' ', siswa.nama, ', ', tagihan.jenis, ' ', tagihan.periode, ' (', pembayaran.metode, ', tanggal ', {$tanggal('pembayaran')}, ')')", $batal)
            ->join('tagihan', 'tagihan.id', '=', 'pembayaran.tagihan_id')->join('siswa', 'siswa.id', '=', 'tagihan.siswa_id');
        $tabung = fn (bool $batal) => $kolom('tabungan', $batal ? 'Tabungan dibatalkan' : 'Tabungan dicatat',
            "concat(if(tabungan.jenis = 'setor', 'Setor', 'Tarik'), ' tabungan ', siswa.nama, ' (', siswa.nis, '), tanggal ', {$tanggal('tabungan')})", $batal)
            ->join('siswa', 'siswa.id', '=', 'tabungan.siswa_id');
        $keluar = "concat(uraian, ' (', sumber_dana, ', ', kategori, ', tanggal ', {$tanggal('pengeluaran')}, ')')";
        $terima = "concat(uraian, ' (', sumber_dana, ', ', metode, ', tanggal ', {$tanggal('penerimaan')}, ')')";
        $pindah = "concat(case arah when 'setor' then 'Setor ke bank' when 'tarik' then 'Tarik dari bank' else 'Pindah antar-rekening' end,
            ', ', sumber_dana, coalesce(concat(' ke ', ke_sumber_dana), ''), coalesce(concat(', ', keterangan), ''), ' (tanggal ', {$tanggal('pindah_kas')}, ')')";

        $hasil = DB::table('log_keuangan')->selectRaw('created_at as waktu, user_id, aksi, uraian, jumlah, id as urutan');
        foreach ([false, true] as $batal) {
            $hasil->unionAll($bayar($batal))
                ->unionAll($kolom('pengeluaran', $batal ? 'Pengeluaran dibatalkan' : 'Pengeluaran dicatat', $keluar, $batal))
                ->unionAll($kolom('penerimaan', $batal ? 'Penerimaan dibatalkan' : 'Penerimaan dicatat', $terima, $batal))
                ->unionAll($kolom('pindah_kas', $batal ? 'Perpindahan uang dibatalkan' : 'Perpindahan uang dicatat', $pindah, $batal))
                ->unionAll($tabung($batal));
        }

        return $hasil;
    }
}
