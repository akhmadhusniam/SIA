<?php

namespace App\Http\Controllers;

use App\Models\CatatanSiswa;
use App\Models\Kelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Prestasi dan pelanggaran per kelas. Dicatat guru kelas itu atau admin; kepala sekolah melihat. */
class CatatanSiswaController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['kelas_id' => 'nullable|integer', 'jenis' => ['nullable', Rule::in(array_keys(CatatanSiswa::JENIS))]]);
        $daftarKelas = Kelas::untuk($request->user())->get();
        $kelas = isset($f['kelas_id']) ? $daftarKelas->firstWhere('id', $f['kelas_id']) : $daftarKelas->first();
        abort_if(isset($f['kelas_id']) && ! $kelas, 403);

        return view('catatan-siswa.index', [
            'daftarKelas' => $daftarKelas,
            'kelas' => $kelas?->load('siswa', 'tahunAjaran'),
            'catatan' => $kelas ? CatatanSiswa::with('siswa', 'petugas', 'kelas.tahunAjaran')->where('kelas_id', $kelas->id)
                ->when($f['jenis'] ?? null, fn ($q, $j) => $q->where('jenis', $j))->orderByDesc('tanggal')->orderByDesc('id')->paginate(50)->withQueryString() : null,
        ]);
    }

    public function store(Request $request, Kelas $kelas): RedirectResponse
    {
        Gate::authorize('catat-siswa', $kelas);
        $tahun = $kelas->tahunAjaran;
        $data = $request->validate([
            // Hanya anggota kelas ini.
            'siswa_id' => ['required', 'integer', Rule::exists('kelas_siswa', 'siswa_id')->where('kelas_id', $kelas->id)],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today()->toDateString(), 'after_or_equal:'.$tahun->rentang(1)[0], 'before_or_equal:'.$tahun->rentang(2)[1]],
            'jenis' => ['required', Rule::in(array_keys(CatatanSiswa::JENIS))],
            'uraian' => 'required|string|max:255',
            'tingkat' => ['required_if:jenis,prestasi', 'nullable', Rule::in(CatatanSiswa::TINGKAT)],
            'tindak_lanjut' => 'nullable|string|max:255',
        ]);
        $prestasi = $data['jenis'] === 'prestasi';
        CatatanSiswa::create([...$data, 'tingkat' => $prestasi ? $data['tingkat'] : null, 'tindak_lanjut' => $prestasi ? null : $data['tindak_lanjut'] ?? null,
            'kelas_id' => $kelas->id, 'dicatat_oleh' => $request->user()->id]);

        return back()->with('sukses', CatatanSiswa::JENIS[$data['jenis']].' tercatat.');
    }

    public function destroy(CatatanSiswa $catatan): RedirectResponse
    {
        Gate::authorize('hapus-catatan-siswa', $catatan);
        $catatan->delete();

        return back()->with('sukses', 'Catatan dihapus.');
    }
}
