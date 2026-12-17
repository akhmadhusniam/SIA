<?php

namespace App\Http\Controllers;

use App\Models\Pengeluaran;
use App\Models\PindahKas;
use App\Support\Kas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PindahKasController extends Controller
{
    public function index(): View
    {
        return view('kas.pindah', ['daftar' => PindahKas::with('petugas')->orderByDesc('tanggal')->orderByDesc('id')->paginate(25)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:'.today()->toDateString(),
            'arah' => ['required', Rule::in(array_keys(PindahKas::ARAH))],
            'sumber_dana' => ['required', Rule::in(Pengeluaran::SUMBER_DANA)],
            'ke_sumber_dana' => ['required_if:arah,antar', 'nullable', Rule::in(Pengeluaran::SUMBER_DANA)],
            'jumlah' => 'required|integer|between:1,4000000000',
            'keterangan' => 'nullable|string|max:255',
        ]);
        if ($data['arah'] !== 'antar') {
            $data['ke_sumber_dana'] = null;
        } elseif (Kas::tempat('transfer', $data['sumber_dana']) === Kas::tempat('transfer', $data['ke_sumber_dana'])) {
            throw ValidationException::withMessages(['ke_sumber_dana' => 'Rekening asal dan tujuan harus berbeda.']);
        }
        Kas::kurangi($data['sumber_dana'], $data['arah'] === 'setor' ? 'tunai' : 'transfer', $data['tanggal'], fn () => PindahKas::create([...$data, 'dicatat_oleh' => $request->user()->id]));

        return back()->with('sukses', PindahKas::ARAH[$data['arah']].' tercatat.');
    }

    public function batal(Request $request, PindahKas $pindahKas): RedirectResponse
    {
        $data = $request->validate(['alasan_batal' => 'required|string|max:255']);
        // Yang berkurang saat dibatalkan adalah tempat tujuannya.
        $diubah = Kas::kurangi($pindahKas->ke_sumber_dana ?? $pindahKas->sumber_dana, $pindahKas->arah === 'tarik' ? 'tunai' : 'transfer', $pindahKas->tanggal->toDateString(), fn () => PindahKas::whereKey($pindahKas->id)->whereNull('dibatalkan_at')
            ->update([...$data, 'dibatalkan_at' => now(), 'dibatalkan_oleh' => $request->user()->id]));

        return $diubah
            ? back()->with('sukses', 'Catatan dibatalkan.')
            : back()->with('gagal', 'Catatan ini sudah dibatalkan sebelumnya.');
    }
}
