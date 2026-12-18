<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\HariLibur;
use App\Models\Izin;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Support\Excel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AbsensiController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['kelas_id' => 'nullable|integer', 'tanggal' => 'nullable|date_format:Y-m-d']);
        $tanggal = $f['tanggal'] ?? today()->toDateString();
        [$daftarKelas, $kelas] = $this->pilihKelas($request);
        $kelas?->load(['siswa.absensi' => fn ($q) => $q->where('tanggal', $tanggal)]);

        return view('absensi.index', [...compact('daftarKelas', 'kelas', 'tanggal'), 'libur' => HariLibur::pada($tanggal),
            'izin' => $kelas ? Izin::with('siswa')->whereIn('siswa_id', $kelas->siswa->modelKeys())->terkaitTanggal($tanggal)->orderBy('mulai')->get() : collect()]);
    }

    public function store(Request $request, Kelas $kelas): RedirectResponse
    {
        Gate::authorize('isi-absensi', $kelas);
        $tahun = $kelas->tahunAjaran;
        $data = $request->validate([
            'tanggal' => [
                'required', 'date_format:Y-m-d', 'before_or_equal:'.today()->toDateString(),
                'after_or_equal:'.$tahun->rentang(1)[0], 'before_or_equal:'.$tahun->rentang(2)[1],
            ],
            'status' => 'required|array',
            'status.*' => ['required', Rule::in(array_keys(Absensi::STATUS))],
            'keterangan.*' => 'nullable|string|max:255',
        ]);

        // Iterasi dari anggota kelas, bukan dari input, supaya id siswa kelas lain diabaikan.
        $baris = $kelas->siswa()->pluck('siswa.id')->filter(fn ($id) => isset($data['status'][$id]))->map(fn ($id) => [
            'siswa_id' => $id,
            'tanggal' => $data['tanggal'],
            'status' => $data['status'][$id],
            'keterangan' => $data['keterangan'][$id] ?? null,
            'dicatat_oleh' => $request->user()->id,
        ]);
        Absensi::upsert($baris->values()->all(), ['siswa_id', 'tanggal'], ['status', 'keterangan', 'dicatat_oleh']);

        return back()->with('sukses', "Absensi {$kelas->nama} tersimpan untuk {$baris->count()} siswa.");
    }

    public function rekap(Request $request): View|BinaryFileResponse
    {
        $f = $request->validate(['kelas_id' => 'nullable|integer', 'bulan' => 'nullable|date_format:Y-m']);
        $awal = Carbon::createFromFormat('!Y-m', $f['bulan'] ?? today()->format('Y-m'));
        [$daftarKelas, $kelas] = $this->pilihKelas($request);
        $akhir = $awal->copy()->endOfMonth()->toDateString();
        $kelas?->load(['siswa.absensi' => fn ($q) => $q->whereBetween('tanggal', [$awal->toDateString(), $akhir])]);
        $efektif = HariLibur::hariEfektif($awal->toDateString(), $akhir);

        if ($kelas && $request->boolean('ekspor')) {
            return Excel::unduh("absensi-{$kelas->nama}-{$awal->format('Y-m')}", ['NIS', 'Nama', ...array_values(Absensi::STATUS), 'Hari efektif'], $kelas->siswa->map(fn (Siswa $s) => [
                $s->nis, $s->nama, ...array_map(fn ($kode) => $s->absensi->where('status', $kode)->count(), array_keys(Absensi::STATUS)), $efektif->count(),
            ]));
        }

        if ($kelas && $request->boolean('cetak')) {
            return view('absensi.cetak', [
                'kelas' => $kelas->load('wali', 'tahunAjaran'), 'awal' => $awal, 'efektif' => $efektif,
                'libur' => HariLibur::where('mulai', '<=', $akhir)->where('selesai', '>=', $awal->toDateString())->orderBy('mulai')->get(),
            ]);
        }

        $tercatat = $kelas?->siswa->flatMap->absensi->map(fn (Absensi $a) => $a->tanggal->toDateString())->unique() ?? collect();

        return view('absensi.rekap', [...compact('daftarKelas', 'kelas', 'awal', 'efektif'), 'belumDicatat' => HariLibur::belumDicatat($efektif, $tercatat)]);
    }

    /** @return array{Collection, ?Kelas} Daftar kelas yang boleh dilihat dan kelas terpilih. */
    private function pilihKelas(Request $request): array
    {
        $daftar = Kelas::untuk($request->user())->get();
        $kelas = $request->filled('kelas_id') ? $daftar->firstWhere('id', $request->integer('kelas_id')) : $daftar->first();
        abort_if($request->filled('kelas_id') && ! $kelas, 403);

        return [$daftar, $kelas];
    }
}
