<?php

namespace App\Http\Controllers;

use App\Models\AbsensiGuru;
use App\Models\Guru;
use App\Models\HariLibur;
use App\Support\Excel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AbsensiGuruController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['tanggal' => 'nullable|date_format:Y-m-d']);
        $tanggal = $f['tanggal'] ?? today()->toDateString();

        return view('absensi-guru.index', [
            'tanggal' => $tanggal,
            'libur' => HariLibur::pada($tanggal),
            'guru' => Guru::where('aktif', true)->with(['absensi' => fn ($q) => $q->where('tanggal', $tanggal)])->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:'.today()->toDateString(),
            'status' => 'required|array',
            'status.*' => ['required', Rule::in(array_keys(AbsensiGuru::STATUS))],
            'keterangan.*' => 'nullable|string|max:255',
        ]);
        $baris = Guru::where('aktif', true)->whereIn('id', array_keys($data['status']))->pluck('id')->map(fn ($id) => [
            'guru_id' => $id,
            'tanggal' => $data['tanggal'],
            'status' => $data['status'][$id],
            'keterangan' => $data['keterangan'][$id] ?? null,
            'dicatat_oleh' => $request->user()->id,
        ]);
        AbsensiGuru::upsert($baris->all(), ['guru_id', 'tanggal'], ['status', 'keterangan', 'dicatat_oleh']);

        return back()->with('sukses', "Absensi tersimpan untuk {$baris->count()} guru.");
    }

    public function rekap(Request $request): View|BinaryFileResponse
    {
        $f = $request->validate(['bulan' => 'nullable|date_format:Y-m']);
        $awal = Carbon::createFromFormat('!Y-m', $f['bulan'] ?? today()->format('Y-m'));
        $rentang = [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()];
        // Guru yang sudah nonaktif tetap muncul pada bulan saat absensinya masih tercatat.
        $guru = Guru::with(['absensi' => fn ($q) => $q->whereBetween('tanggal', $rentang)])
            ->where(fn ($q) => $q->where('aktif', true)->orWhereHas('absensi', fn ($a) => $a->whereBetween('tanggal', $rentang)))
            ->orderBy('nama')->get();

        if ($request->boolean('ekspor')) {
            return Excel::unduh("absensi-guru-{$awal->format('Y-m')}", ['NIP', 'Nama', ...array_values(AbsensiGuru::STATUS)], $guru->map(fn (Guru $g) => [
                $g->nip, $g->nama, ...array_map(fn ($kode) => $g->absensi->where('status', $kode)->count(), array_keys(AbsensiGuru::STATUS)),
            ]));
        }

        $efektif = HariLibur::hariEfektif(...$rentang);

        return view('absensi-guru.rekap', [...compact('guru', 'awal', 'efektif'), 'belumDicatat' => HariLibur::belumDicatat($efektif, $guru->flatMap->absensi->pluck('tanggal')->unique())]);
    }
}
