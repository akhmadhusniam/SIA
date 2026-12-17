<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\JurnalMengajar;
use App\Models\Kelas;
use App\Models\Pengajaran;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GuruController extends Controller
{
    public function index(): View
    {
        return view('guru.index', ['guru' => Guru::with('user')->orderByDesc('aktif')->orderBy('nama')->get()]);
    }

    /** Ringkasan satu guru: kelas perwalian dan mapel yang diajar tahun ini, kehadiran dan keterisian jurnal bulan ini. */
    public function show(Guru $guru): View
    {
        $tahun = TahunAjaran::aktif();
        $bulan = today()->startOfMonth();

        return view('guru.show', [
            'guru' => $guru->load('user'),
            'waliKelas' => Kelas::where(['tahun_ajaran_id' => $tahun?->id, 'wali_guru_id' => $guru->id])->orderBy('nama')->pluck('nama'),
            'pengajaran' => Pengajaran::with('kelas', 'mapel')->withCount('jadwal')->where('guru_id', $guru->id)
                ->whereRelation('kelas.tahunAjaran', 'aktif', true)->get()->sortBy(['kelas.nama', 'mapel.urutan']),
            'bulan' => $bulan,
            'kehadiran' => $guru->absensi()->whereBetween('tanggal', [$bulan->toDateString(), $bulan->copy()->endOfMonth()->toDateString()])
                ->toBase()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'jurnal' => JurnalMengajar::keterisian($bulan)[$guru->id] ?? null,
        ]);
    }

    public function create(): View
    {
        return view('guru.form', ['guru' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Guru::create($this->validasi($request));

        return redirect()->route('guru.index')->with('sukses', 'Guru ditambahkan.');
    }

    public function edit(Guru $guru): View
    {
        return view('guru.form', compact('guru'));
    }

    public function update(Request $request, Guru $guru): RedirectResponse
    {
        $guru->update($this->validasi($request, $guru));

        return redirect()->route('guru.index')->with('sukses', 'Data guru diperbarui.');
    }

    public function destroy(Guru $guru): RedirectResponse
    {
        $guru->hapusBesertaAkun();

        return redirect()->route('guru.index')->with('sukses', 'Guru dihapus.');
    }

    private function validasi(Request $request, ?Guru $guru = null): array
    {
        return $request->validate([
            'nip' => ['nullable', 'string', 'max:30', 'alpha_dash', Rule::unique('guru')->ignore($guru), Rule::unique('users', 'username')->ignore($guru?->user_id)],
            'nama' => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            'telepon' => 'nullable|string|max:20',
            'aktif' => 'required|boolean',
        ]);
    }
}
