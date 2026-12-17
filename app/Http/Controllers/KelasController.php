<?php

namespace App\Http\Controllers;

use App\Models\CatatanRapor;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KelasController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['tahun_ajaran_id' => 'nullable|integer|exists:tahun_ajaran,id']);
        $tahun = isset($f['tahun_ajaran_id']) ? TahunAjaran::find($f['tahun_ajaran_id']) : TahunAjaran::aktif();

        return view('kelas.index', [
            'tahun' => $tahun,
            'semuaTahun' => TahunAjaran::orderByDesc('tahun_mulai')->get()->pluck('nama', 'id'),
            'daftar' => Kelas::with('wali')->withCount('siswa')->where('tahun_ajaran_id', $tahun?->id)->orderBy('nama')->get(),
            'guru' => Guru::where('aktif', true)->orderBy('nama')->pluck('nama', 'id'),
        ]);
    }

    /** Kelas baru langsung berisi semua mapel yang diampu wali kelas; guru mapel khusus diganti di halaman kelas. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tahun_ajaran_id' => 'required|integer|exists:tahun_ajaran,id',
            'nama' => ['required', 'string', 'max:20', Rule::unique('kelas')->where('tahun_ajaran_id', $request->integer('tahun_ajaran_id'))],
            'tingkat' => 'required|integer|between:1,6',
            'wali_guru_id' => ['required', 'integer', Rule::exists('guru', 'id')->where('aktif', true)],
        ]);

        $kelas = DB::transaction(function () use ($data) {
            $kelas = Kelas::create($data);
            $kelas->pengajaran()->createMany(
                Mapel::pluck('id')->map(fn ($id) => ['mapel_id' => $id, 'guru_id' => $data['wali_guru_id']])
            );

            return $kelas;
        });

        return redirect()->route('kelas.show', $kelas)->with('sukses', 'Kelas dibuat. Atur guru mapel dan tambahkan siswa.');
    }

    /** Kartu pelajar siswa aktif di kelas ini, atau satu siswa saja lewat ?siswa_id. */
    public function kartu(Request $request, Kelas $kelas): View
    {
        $f = $request->validate(['siswa_id' => 'nullable|integer']);
        $siswa = $kelas->siswa()->where('siswa.status', 'aktif')
            ->when($f['siswa_id'] ?? null, fn ($q, $id) => $q->where('siswa.id', $id))->orderBy('siswa.nama')->get();
        abort_if($siswa->isEmpty(), 404, 'Tidak ada siswa aktif untuk dibuatkan kartu.');

        return view('kelas.kartu', ['kelas' => $kelas->load('tahunAjaran'), 'siswa' => $siswa]);
    }

    public function show(Request $request, Kelas $kelas): View
    {
        $f = $request->validate(['asal' => 'nullable|integer|exists:kelas,id']);
        $kelas->load('tahunAjaran', 'wali', 'siswa.user', 'pengajaran');

        return view('kelas.show', [
            'kelas' => $kelas,
            'mapel' => Mapel::orderBy('urutan')->get(),
            // Guru nonaktif yang masih tercatat di kelas ini tetap muncul, supaya tidak terhapus saat disimpan.
            'guru' => Guru::where('aktif', true)
                ->orWhereIn('id', $kelas->pengajaran->pluck('guru_id')->push($kelas->wali_guru_id)->filter())
                ->orderBy('nama')->pluck('nama', 'id'),
            'kelasAsal' => Kelas::with('tahunAjaran')->where('tahun_ajaran_id', '!=', $kelas->tahun_ajaran_id)
                ->orderByDesc('tahun_ajaran_id')->orderBy('nama')->get()
                ->mapWithKeys(fn ($k) => [$k->id => "{$k->nama} ({$k->tahunAjaran->nama})"]),
            'calon' => Siswa::where('status', 'aktif')
                ->whereDoesntHave('kelas', fn ($q) => $q->where('kelas.tahun_ajaran_id', $kelas->tahun_ajaran_id))
                ->when($f['asal'] ?? null, fn ($q, $asal) => $q->whereRelation('kelas', 'kelas.id', $asal))
                ->orderBy('nama')->get(),
            // Siswa yang di rapor semester 2 kelas asalnya ditetapkan tinggal kelas.
            'tinggal' => CatatanRapor::where(['semester' => 2, 'naik' => false])
                ->whereIn('tahun_ajaran_id', Kelas::whereKey($f['asal'] ?? 0)->select('tahun_ajaran_id'))->pluck('siswa_id'),
        ]);
    }

    public function update(Request $request, Kelas $kelas): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:20', Rule::unique('kelas')->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->ignore($kelas)],
            'tingkat' => 'required|integer|between:1,6',
            'wali_guru_id' => 'required|integer|exists:guru,id',
            'guru' => 'array',
            'guru.*' => 'nullable|integer|exists:guru,id',
        ]);

        DB::transaction(function () use ($kelas, $data) {
            $kelas->update(collect($data)->except('guru')->all());
            foreach (Mapel::pluck('id') as $mapelId) {
                $guruId = $data['guru'][$mapelId] ?? null;
                $guruId
                    ? $kelas->pengajaran()->updateOrCreate(['mapel_id' => $mapelId], ['guru_id' => $guruId])
                    : $kelas->pengajaran()->where('mapel_id', $mapelId)->delete();
            }
            Jadwal::pastikanTidakBentrok($kelas); // guru pengganti bisa sudah mengajar di jam yang sama
        });

        return back()->with('sukses', 'Kelas diperbarui.');
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        $kelas->delete();

        return redirect()->route('kelas.index')->with('sukses', 'Kelas dihapus.');
    }

    public function tambahSiswa(Request $request, Kelas $kelas): RedirectResponse
    {
        $data = $request->validate([
            'siswa_id' => 'required|array',
            'siswa_id.*' => ['integer', 'distinct', Rule::exists('siswa', 'id')->where('status', 'aktif')],
        ]);
        $kelas->siswa()->attach($data['siswa_id'], ['tahun_ajaran_id' => $kelas->tahun_ajaran_id]);

        return redirect()->route('kelas.show', $kelas)->with('sukses', count($data['siswa_id']).' siswa ditambahkan ke kelas.');
    }

    /** Lewat model satu per satu, supaya akun siswa ikut nonaktif. */
    public function luluskan(Kelas $kelas): RedirectResponse
    {
        abort_unless($kelas->tingkat === 6, 403);
        $siswa = $kelas->siswa()->with('user')->where('siswa.status', 'aktif')->get();
        DB::transaction(fn () => $siswa->each(fn (Siswa $s) => $s->update(['status' => 'lulus'])));

        return back()->with('sukses', "{$siswa->count()} siswa {$kelas->nama} dinyatakan lulus.");
    }

    public function keluarkanSiswa(Kelas $kelas, Siswa $siswa): RedirectResponse
    {
        $kelas->siswa()->detach($siswa);

        return back()->with('sukses', "{$siswa->nama} dikeluarkan dari kelas. Nilai dan absensinya tetap tersimpan.");
    }
}
