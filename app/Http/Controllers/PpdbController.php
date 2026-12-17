<?php

namespace App\Http\Controllers;

use App\Models\Pendaftar;
use App\Models\Pengaturan;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Support\Excel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PpdbController extends Controller
{
    /** Halaman umum, tanpa login. */
    public function daftar(): View
    {
        return view('ppdb.daftar', ['tahun' => Pendaftar::tahunDibuka()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tahun = Pendaftar::tahunDibuka() ?? abort(403, 'Pendaftaran sedang ditutup.');
        $data = $request->validate([
            ...Arr::except(SiswaController::aturan(), ['nis', 'status']),
            'nama' => ['required', 'string', 'max:255', Rule::unique('pendaftar')->where('tahun_ajaran_id', $tahun->id)->where('tanggal_lahir', $request->string('tanggal_lahir')->toString())],
            'nisn' => 'nullable|digits:10', // keunikan terhadap siswa diperiksa saat daftar ulang, bukan diumumkan ke publik
            'telepon_wali' => 'required|string|max:20',
            // Di data siswa tidak wajib demi data lama; pendaftar baru wajib mengisi agama dan nama ibu kandung.
            'agama' => ['required', Rule::in(Siswa::AGAMA)],
            'nama_ibu' => 'required|string|max:255',
            'asal_sekolah' => 'nullable|string|max:255',
            ...array_fill_keys(array_keys(Pendaftar::BERKAS), 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120'),
        ], ['nama.unique' => 'Anak dengan nama dan tanggal lahir ini sudah terdaftar. Hubungi sekolah jika nomor pendaftarannya hilang.']);
        // Baris dibuat dulu: pendaftaran ganda yang ditolak database tidak meninggalkan berkas.
        $pendaftar = DB::transaction(function () use ($request, $data, $tahun) {
            $p = Pendaftar::create([...Arr::except($data, array_keys(Pendaftar::BERKAS)), 'tahun_ajaran_id' => $tahun->id]);
            $p->update(array_map(fn ($berkas) => $berkas->store('ppdb', 'local'), Arr::only($request->allFiles(), array_keys(Pendaftar::BERKAS))));

            return $p;
        });

        return redirect()->route('ppdb.status')->with('nomorBaru', $pendaftar->nomor);
    }

    public function status(): View
    {
        return view('ppdb.status', ['pendaftar' => null]);
    }

    /** Butuh nomor dan tanggal lahir, supaya status anak lain tidak bisa ditebak dari nomor urut. */
    public function cekStatus(Request $request): View|RedirectResponse
    {
        $data = $request->validate(['nomor' => 'required|string|max:20', 'tanggal_lahir' => 'required|date_format:Y-m-d']);
        $pendaftar = preg_match('/^(?:PPDB-)?(\d{1,9})$/i', trim($data['nomor']), $cocok)
            ? Pendaftar::where('tanggal_lahir', $data['tanggal_lahir'])->find((int) $cocok[1]) : null;

        return $pendaftar
            ? view('ppdb.status', compact('pendaftar'))
            : back()->withInput()->withErrors(['nomor' => 'Nomor pendaftaran dan tanggal lahir tidak cocok.']);
    }

    public function index(Request $request): View|BinaryFileResponse
    {
        $f = $request->validate([
            'tahun_ajaran_id' => 'nullable|integer',
            'status' => ['nullable', Rule::in(array_keys(Pendaftar::STATUS))],
            'q' => 'nullable|string|max:100',
        ]);
        $semuaTahun = TahunAjaran::orderByDesc('tahun_mulai')->get()->pluck('nama', 'id');
        $dibuka = Pendaftar::tahunDibuka();
        $tahunId = $f['tahun_ajaran_id'] ?? $dibuka->id ?? $semuaTahun->keys()->first();
        $query = Pendaftar::with('siswa')->where('tahun_ajaran_id', $tahunId)
            ->when($f['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($f['q'] ?? null, fn ($q, $cari) => $q->where('nama', 'like', "%{$cari}%"))
            ->orderBy('id');

        if ($request->boolean('ekspor')) {
            $judul = ['Nomor', 'Tanggal Daftar', 'Nama', 'NISN', 'L/P', 'Agama', 'Tempat Lahir', 'Tanggal Lahir', 'Alamat', 'Asal Sekolah', 'Nama Ayah', 'Pekerjaan Ayah', 'Nama Ibu', 'Pekerjaan Ibu', 'Nama Wali', 'Telepon Wali', 'Status', 'NIS'];

            return Excel::unduh('pendaftar', $judul, $query->get()->map(fn (Pendaftar $p) => [
                $p->nomor, $p->created_at->toDateTimeImmutable(), $p->nama, $p->nisn, $p->jenis_kelamin, $p->agama, $p->tempat_lahir, $p->tanggal_lahir,
                $p->alamat, $p->asal_sekolah, $p->nama_ayah, $p->pekerjaan_ayah, $p->nama_ibu, $p->pekerjaan_ibu, $p->nama_wali, $p->telepon_wali, Pendaftar::STATUS[$p->status], $p->siswa?->nis,
            ]));
        }

        return view('ppdb.index', [
            'semuaTahun' => $semuaTahun,
            'tahunId' => $tahunId,
            'dibuka' => $dibuka,
            'jumlah' => Pendaftar::where('tahun_ajaran_id', $tahunId)->toBase()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'pendaftar' => $query->paginate(25)->withQueryString(),
        ]);
    }

    public function berkas(Pendaftar $pendaftar, string $jenis): StreamedResponse
    {
        $path = $pendaftar->only(array_keys(Pendaftar::BERKAS))[$jenis] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: ['X-Content-Type-Options' => 'nosniff']);
    }

    /** Tanpa tahun ajaran berarti pendaftaran ditutup. */
    public function buka(Request $request): RedirectResponse
    {
        $data = $request->validate(['tahun_dibuka' => 'nullable|integer|exists:tahun_ajaran,id']);
        Pengaturan::updateOrCreate(['kunci' => 'ppdb'], ['nilai' => $data['tahun_dibuka'] ?? null]);

        return back()->with('sukses', isset($data['tahun_dibuka']) ? 'Pendaftaran online dibuka.' : 'Pendaftaran online ditutup.');
    }

    public function update(Request $request, Pendaftar $pendaftar): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Pendaftar::STATUS))]]);
        if ($pendaftar->siswa_id) {
            return back()->with('gagal', 'Pendaftar ini sudah menjadi siswa, statusnya tidak bisa diubah.');
        }
        $pendaftar->update($data);

        return back()->with('sukses', "{$pendaftar->nama}: ".Pendaftar::STATUS[$data['status']].'.');
    }

    /** Daftar ulang: pendaftar yang diterima mendapat NIS dan menjadi siswa. */
    public function daftarUlang(Request $request, Pendaftar $pendaftar): RedirectResponse
    {
        DB::transaction(function () use ($request, $pendaftar) {
            $p = Pendaftar::whereKey($pendaftar->id)->where('status', 'diterima')->whereNull('siswa_id')->lockForUpdate()->firstOrFail();
            $data = Validator::make([
                ...$p->only('nama', 'nisn', 'jenis_kelamin', 'agama', 'tempat_lahir', 'alamat', 'nama_ayah', 'pekerjaan_ayah', 'nama_ibu', 'pekerjaan_ibu', 'nama_wali', 'telepon_wali'),
                'tanggal_lahir' => $p->tanggal_lahir->toDateString(),
                'nis' => $request->input('nis'),
                'status' => 'aktif',
            ], SiswaController::aturan())->validate();
            $p->update(['siswa_id' => Siswa::create($data)->id]);
        });

        return back()->with('sukses', "{$pendaftar->nama} menjadi siswa. Masukkan ke kelasnya lewat menu Kelas.");
    }

    public function destroy(Pendaftar $pendaftar): RedirectResponse
    {
        if ($pendaftar->siswa_id) {
            return back()->with('gagal', 'Pendaftar ini sudah menjadi siswa, jadi tidak bisa dihapus.');
        }
        $pendaftar->delete();
        Storage::disk('local')->delete(array_values(array_filter($pendaftar->only(array_keys(Pendaftar::BERKAS)))));

        return back()->with('sukses', 'Pendaftar dihapus.');
    }
}
