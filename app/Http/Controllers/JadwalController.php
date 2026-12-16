<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JadwalController extends Controller
{
    /** Admin dan kepala sekolah memilih kelas; guru melihat jadwal mengajarnya; siswa melihat jadwal kelasnya. */
    public function index(Request $request): View
    {
        $request->validate(['kelas_id' => 'nullable|integer']);
        $user = $request->user();
        $tahun = TahunAjaran::aktif();
        $daftarKelas = $user->lihatSemua() ? Kelas::untuk($user)->get() : collect();
        $kelas = match (true) {
            $user->role === Role::Siswa => $tahun ? $user->siswa->kelasPada($tahun) : null,
            $request->filled('kelas_id') => $daftarKelas->firstWhere('id', $request->integer('kelas_id')),
            default => $daftarKelas->first(),
        };

        $query = Jadwal::with('pengajaran.mapel', 'pengajaran.guru', 'pengajaran.kelas')->orderBy('mulai');
        $user->role === Role::Guru
            ? $query->whereRelation('pengajaran', 'guru_id', $user->guru->id)->whereRelation('pengajaran.kelas.tahunAjaran', 'aktif', true)
            : $query->whereRelation('pengajaran', 'kelas_id', $kelas?->id);

        return view('jadwal.index', [
            'daftarKelas' => $daftarKelas,
            'kelas' => $kelas,
            'jadwal' => $query->get()->groupBy('hari'),
            'pengajaran' => $kelas ? $kelas->pengajaran()->with('mapel', 'guru')->get()->sortBy('mapel.urutan')
                ->mapWithKeys(fn ($p) => [$p->id => "{$p->mapel->nama} ({$p->guru->nama})"]) : collect(),
        ]);
    }

    public function store(Request $request, Kelas $kelas): RedirectResponse
    {
        $data = $request->validate([
            'pengajaran_id' => ['required', 'integer', Rule::exists('pengajaran', 'id')->where('kelas_id', $kelas->id)],
            'hari' => ['required', 'integer', Rule::in(array_keys(Jadwal::HARI))],
            'mulai' => 'required|date_format:H:i',
            'selesai' => 'required|date_format:H:i|after:mulai',
        ]);

        DB::transaction(function () use ($data, $kelas) {
            Jadwal::create($data);
            Jadwal::pastikanTidakBentrok($kelas);
        });

        // Hari dan jam selesai dikembalikan ke formulir, supaya pelajaran berikutnya tinggal dilanjutkan.
        return back()->with('sukses', 'Jadwal ditambahkan.')->with('lanjut', ['hari' => $data['hari'], 'mulai' => $data['selesai']]);
    }

    public function destroy(Jadwal $jadwal): RedirectResponse
    {
        $jadwal->delete();

        return back()->with('sukses', 'Jadwal dihapus.');
    }
}
