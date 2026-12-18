<?php

namespace App\Http\Controllers;

use App\Models\CatatanRapor;
use App\Models\Mapel;
use App\Models\Pendaftar;
use App\Models\Siswa;
use App\Models\Surat;
use App\Models\Tabungan;
use App\Models\TahunAjaran;
use App\Support\Excel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SiswaController extends Controller
{
    public function index(Request $request): View|BinaryFileResponse
    {
        $f = $request->validate(['q' => 'nullable|string|max:100', 'status' => ['nullable', Rule::in(array_keys(Siswa::STATUS))]]);

        $query = Siswa::with(['user', 'kelas' => fn ($q) => $q->whereRelation('tahunAjaran', 'aktif', true)])
            ->cari($f['q'] ?? null)
            ->where('status', $f['status'] ?? 'aktif')
            ->orderBy('nama');

        if ($request->boolean('ekspor')) {
            return Excel::unduh('siswa', [...ImporSiswaController::KOLOM, 'Status'], $query->get()->map(fn (Siswa $s) => [
                $s->nis, $s->nisn, $s->nama, $s->jenis_kelamin, $s->agama, $s->tempat_lahir, $s->tanggal_lahir, $s->alamat,
                $s->nama_ayah, $s->pekerjaan_ayah, $s->nama_ibu, $s->pekerjaan_ibu, $s->nama_wali, $s->telepon_wali, $s->kelas->first()?->nama, Siswa::STATUS[$s->status],
            ]));
        }

        return view('siswa.index', ['siswa' => $query->paginate(25)->withQueryString()]);
    }

    public function create(): View
    {
        return view('siswa.form', ['siswa' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Siswa::create($this->validasi($request));

        return redirect()->route('siswa.index')->with('sukses', 'Siswa ditambahkan.');
    }

    public function edit(Siswa $siswa): View
    {
        return view('siswa.form', compact('siswa'));
    }

    public function update(Request $request, Siswa $siswa): RedirectResponse
    {
        $siswa->update($this->validasi($request, $siswa));

        return redirect()->route('siswa.index')->with('sukses', 'Data siswa diperbarui.');
    }

    /** Riwayat lengkap satu siswa: identitas, kelas per tahun, nilai, ketidakhadiran, dan keterangan keluar. */
    /** Ringkasan satu siswa untuk menjawab pertanyaan orang tua: identitas, kelas, absensi semester ini, dan tagihan belum lunas. */
    public function show(Siswa $siswa): View
    {
        $tahun = TahunAjaran::aktif();

        return view('siswa.show', [
            'siswa' => $siswa->load('user'),
            'tahun' => $tahun,
            'kelas' => $tahun ? $siswa->kelasPada($tahun)?->load('wali') : null,
            'absensi' => $tahun ? $siswa->absensi()->whereBetween('tanggal', $tahun->rentang($tahun->semester_aktif))->toBase()
                ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status') : collect(),
            'tagihan' => $siswa->tagihan()->denganTerbayar()->belumLunas()->with('siswa')->orderBy('periode')->get(),
            'saldoTabungan' => Tabungan::saldo($siswa->id),
            'catatanSiswa' => $siswa->catatan()->with('kelas.tahunAjaran')->orderByDesc('tanggal')->orderByDesc('id')->get(),
        ]);
    }

    public function induk(Siswa $siswa): View
    {
        $siswa->load(['nilai', 'absensi' => fn ($q) => $q->where('status', '!=', 'H')]);

        return view('siswa.induk', [
            'siswa' => $siswa,
            'kelas' => $siswa->kelas()->with('tahunAjaran', 'wali')->orderBy('kelas.tahun_ajaran_id')->get(),
            'nilai' => $siswa->nilai,
            'mapel' => Mapel::orderBy('urutan')->get(),
            'catatan' => CatatanRapor::where('siswa_id', $siswa->id)->get()->keyBy(fn ($c) => "{$c->tahun_ajaran_id}-{$c->semester}"),
            'pendaftar' => Pendaftar::where('siswa_id', $siswa->id)->first(),
            'pindah' => Surat::where(['siswa_id' => $siswa->id, 'jenis' => 'pindah'])->latest('tanggal')->latest('id')->first(),
            'masuk' => Surat::where(['siswa_id' => $siswa->id, 'jenis' => 'masuk'])->first(),
            // Buku induk arsip permanen: hanya prestasi, pelanggaran cukup di profil.
            'prestasi' => $siswa->catatan()->with('kelas')->where('jenis', 'prestasi')->orderBy('tanggal')->get(),
        ]);
    }

    public function destroy(Siswa $siswa): RedirectResponse
    {
        $siswa->hapusBesertaAkun();

        return redirect()->route('siswa.index')->with('sukses', 'Siswa dihapus.');
    }

    private function validasi(Request $request, ?Siswa $siswa = null): array
    {
        return $request->validate(self::aturan($siswa));
    }

    /** Dipakai juga oleh impor Excel. */
    public static function aturan(?Siswa $siswa = null): array
    {
        return [
            // NIS menjadi username, jadi juga tidak boleh sama dengan akun lain.
            'nis' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('siswa')->ignore($siswa), Rule::unique('users', 'username')->ignore($siswa?->user_id)],
            'nisn' => ['nullable', 'digits:10', Rule::unique('siswa')->ignore($siswa)],
            'nama' => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            // Tidak wajib, supaya template impor lama dan daftar ulang PPDB tetap bisa dipakai.
            'agama' => ['nullable', Rule::in(Siswa::AGAMA)],
            'tempat_lahir' => 'required|string|max:255',
            'tanggal_lahir' => 'required|date_format:Y-m-d|before_or_equal:'.today()->toDateString(),
            'alamat' => 'required|string|max:500',
            'nama_ayah' => 'nullable|string|max:255',
            'nama_ibu' => 'nullable|string|max:255',
            'pekerjaan_ayah' => 'nullable|string|max:100',
            'pekerjaan_ibu' => 'nullable|string|max:100',
            'nama_wali' => 'required|string|max:255',
            'telepon_wali' => 'nullable|string|max:20',
            'status' => ['required', Rule::in(array_keys(Siswa::STATUS))],
        ];
    }
}
