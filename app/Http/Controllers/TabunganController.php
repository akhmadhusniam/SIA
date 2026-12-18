<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\Tabungan;
use App\Models\TahunAjaran;
use App\Support\Excel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Admin mencatat; kepala sekolah melihat; orang tua melihat milik anaknya di Beranda. */
class TabunganController extends Controller
{
    public function index(Request $request): View|BinaryFileResponse
    {
        $f = $request->validate(['q' => 'nullable|string|max:100', 'kelas_id' => 'nullable|integer']);
        $tahun = TahunAjaran::aktif();
        // Siswa yang sudah keluar tetap tampil selama saldonya belum diambil.
        $query = Siswa::query()->select('siswa.*')->selectRaw(Tabungan::SQL_SALDO.' as saldo')
            ->where(fn ($q) => $q->where('status', 'aktif')->orWhereRaw(Tabungan::SQL_SALDO.' > 0'))
            ->when($f['q'] ?? null, fn ($q, $cari) => $q->cari($cari))
            ->when($f['kelas_id'] ?? null, fn ($q, $id) => $q->whereRelation('kelas', 'kelas.id', $id))
            ->with(['kelas' => fn ($q) => $q->where('kelas.tahun_ajaran_id', $tahun?->id)])->orderBy('nama');
        $total = (int) DB::query()->fromSub((clone $query)->setEagerLoads([])->reorder(), 's')->sum('saldo');

        if ($request->boolean('ekspor')) {
            return Excel::unduh('tabungan-'.today()->toDateString(), ['NIS', 'Nama', 'Kelas', 'Status', 'Saldo'], $query->get()->map(fn (Siswa $s) => [
                $s->nis, $s->nama, $s->kelas->first()?->nama, Siswa::STATUS[$s->status], (int) $s->saldo,
            ]));
        }

        return view('tabungan.index', [
            'siswa' => $query->paginate(50)->withQueryString(),
            'total' => $total,
            'kelas' => Kelas::where('tahun_ajaran_id', $tahun?->id)->orderBy('nama')->pluck('nama', 'id'),
        ]);
    }

    public function show(Siswa $siswa): View
    {
        $saldo = 0;

        return view('tabungan.show', [
            'siswa' => $siswa,
            // Saldo berjalan dari yang terlama; ditampilkan terbaru di atas.
            'riwayat' => Tabungan::with('petugas')->where('siswa_id', $siswa->id)->orderBy('tanggal')->orderBy('id')->get()
                ->each(function (Tabungan $t) use (&$saldo) {
                    $t->saldo = $t->dibatalkan_at ? null : $saldo += $t->jenis === 'setor' ? $t->jumlah : -$t->jumlah;
                })->reverse(),
            'saldo' => $saldo,
        ]);
    }

    public function store(Request $request, Siswa $siswa): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:'.today()->toDateString(),
            'jenis' => ['required', Rule::in(array_keys(Tabungan::JENIS))],
            'jumlah' => 'required|integer|between:1,100000000',
            'keterangan' => 'nullable|string|max:255',
        ]);
        if ($data['jenis'] === 'setor' && $siswa->status !== 'aktif') {
            throw ValidationException::withMessages(['jenis' => 'Siswa yang sudah keluar hanya bisa menarik tabungan.']);
        }
        Tabungan::ubah($siswa->id, fn () => Tabungan::create([...$data, 'siswa_id' => $siswa->id, 'dicatat_oleh' => $request->user()->id]));

        return back()->with('sukses', Tabungan::JENIS[$data['jenis']].' tabungan tercatat.');
    }

    /** Setoran sekelas, misalnya yang dikumpulkan wali kelas tiap minggu. */
    public function formKelas(Request $request, Kelas $kelas): View
    {
        abort_unless($kelas->tahunAjaran->aktif, 404);
        $tanggal = $request->validate(['tanggal' => 'nullable|date_format:Y-m-d'])['tanggal'] ?? today()->toDateString();

        return view('tabungan.kelas', [
            'kelas' => $kelas,
            'tanggal' => $tanggal,
            'siswa' => $kelas->siswa()->where('status', 'aktif')->select('siswa.*')->selectRaw(Tabungan::SQL_SALDO.' as saldo')->orderBy('nama')->get(),
            'sudahAda' => Tabungan::whereNull('dibatalkan_at')->where(['tanggal' => $tanggal, 'jenis' => 'setor'])
                ->whereIn('siswa_id', $kelas->siswa()->pluck('siswa.id'))->count(),
        ]);
    }

    public function simpanKelas(Request $request, Kelas $kelas): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:'.today()->toDateString(),
            'keterangan' => 'nullable|string|max:255',
            'jumlah' => 'required|array',
            'jumlah.*' => 'nullable|integer|between:1,100000000',
        ]);
        abort_unless($kelas->tahunAjaran->aktif, 404);
        // Dari anggota aktif kelas, bukan dari input, supaya id siswa lain diabaikan. Setoran tidak bisa membuat saldo minus.
        $baris = $kelas->siswa()->where('status', 'aktif')->pluck('siswa.id')->filter(fn ($id) => ! empty($data['jumlah'][$id]))
            ->map(fn ($id) => ['siswa_id' => $id, 'tanggal' => $data['tanggal'], 'jenis' => 'setor', 'jumlah' => (int) $data['jumlah'][$id],
                'keterangan' => $data['keterangan'] ?? null, 'dicatat_oleh' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        if ($baris->isEmpty()) {
            throw ValidationException::withMessages(['jumlah' => 'Belum ada jumlah setoran yang diisi.']);
        }
        Tabungan::insert($baris->values()->all());

        return redirect()->route('tabungan.index', ['kelas_id' => $kelas->id])
            ->with('sukses', "{$baris->count()} setoran kelas {$kelas->nama} tercatat, total Rp ".number_format($baris->sum('jumlah'), 0, ',', '.').'.');
    }

    public function batal(Request $request, Tabungan $tabungan): RedirectResponse
    {
        $data = $request->validate(['alasan_batal' => 'required|string|max:255']);
        $diubah = Tabungan::ubah($tabungan->siswa_id, fn () => Tabungan::whereKey($tabungan->id)->whereNull('dibatalkan_at')
            ->update([...$data, 'dibatalkan_at' => now(), 'dibatalkan_oleh' => $request->user()->id]));

        return $diubah
            ? back()->with('sukses', 'Transaksi tabungan dibatalkan.')
            : back()->with('gagal', 'Transaksi ini sudah dibatalkan sebelumnya.');
    }
}
