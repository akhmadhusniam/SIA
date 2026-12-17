<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\Surat;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuratController extends Controller
{
    private const ATURAN_BERKAS = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120';

    public function index(Request $request): View
    {
        $f = $request->validate(['arah' => 'nullable|in:masuk,keluar', 'q' => 'nullable|string|max:100']);
        $arah = $f['arah'] ?? 'masuk';

        return view('surat.index', [
            'arah' => $arah,
            'surat' => Surat::where('arah', $arah)
                ->when($f['q'] ?? null, fn ($w, $q) => $w->where(fn ($x) => $x->where('perihal', 'like', "%{$q}%")
                    ->orWhere('pihak', 'like', "%{$q}%")->orWhere('nomor_surat', 'like', "%{$q}%")))
                ->orderByDesc('tahun')->orderByDesc('nomor_agenda')->paginate(25)->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        $f = $request->validate(['arah' => 'required|in:masuk,keluar']);

        return view('surat.form', ['surat' => null, 'arah' => $f['arah']]);
    }

    public function store(Request $request): RedirectResponse
    {
        $surat = Surat::catat($this->simpanBerkas($request, $request->validate([
            'arah' => 'required|in:masuk,keluar',
            'nomor_surat' => 'required_if:arah,masuk|nullable|string|max:100',
            'tanggal' => 'required|date_format:Y-m-d',
            'pihak' => 'required|string|max:255',
            'perihal' => 'required|string|max:255',
            'berkas' => self::ATURAN_BERKAS,
        ])));

        return redirect()->route('surat.index', ['arah' => $surat->arah])->with('sukses', "Surat dicatat dengan nomor {$surat->nomor_surat}.");
    }

    public function edit(Surat $surat): View
    {
        return view('surat.form', ['surat' => $surat, 'arah' => $surat->arah]);
    }

    public function update(Request $request, Surat $surat): RedirectResponse
    {
        $berkasLama = $surat->berkas;
        $surat->update($this->simpanBerkas($request, $request->validate([
            ...($surat->arah === 'masuk' ? ['nomor_surat' => 'required|string|max:100'] : []),
            // Nomor agenda dihitung per tahun, jadi tanggal tidak boleh pindah tahun.
            'tanggal' => "required|date_format:Y-m-d|after_or_equal:{$surat->tahun}-01-01|before_or_equal:{$surat->tahun}-12-31",
            'pihak' => 'required|string|max:255',
            'perihal' => 'required|string|max:255',
            'berkas' => self::ATURAN_BERKAS,
        ])));
        if ($berkasLama && $berkasLama !== $surat->berkas) {
            Storage::disk('local')->delete($berkasLama);
        }

        return redirect()->route('surat.index', ['arah' => $surat->arah])->with('sukses', 'Surat diperbarui.');
    }

    public function berkas(Surat $surat): StreamedResponse
    {
        abort_unless($surat->berkas && Storage::disk('local')->exists($surat->berkas), 404);

        return Storage::disk('local')->response($surat->berkas, headers: ['X-Content-Type-Options' => 'nosniff']);
    }

    /** Scan disimpan di disk privat dan hanya dibuka lewat rute yang memeriksa peran. */
    private function simpanBerkas(Request $request, array $data): array
    {
        unset($data['berkas']);

        return $request->hasFile('berkas') ? [...$data, 'berkas' => $request->file('berkas')->store('surat', 'local')] : $data;
    }

    public function keterangan(Siswa $siswa): View
    {
        return view('surat.keterangan', compact('siswa'));
    }

    public function simpanKeterangan(Request $request, Siswa $siswa): RedirectResponse
    {
        if ($siswa->status !== 'aktif') {
            return back()->with('gagal', 'Surat keterangan aktif hanya untuk siswa berstatus aktif.');
        }
        $surat = Surat::catat([
            ...$request->validate(['keperluan' => 'required|string|max:255']),
            'arah' => 'keluar',
            'tanggal' => today()->toDateString(),
            'pihak' => $siswa->nama,
            'perihal' => 'Surat keterangan siswa aktif',
            'siswa_id' => $siswa->id,
            'jenis' => 'aktif',
        ]);

        return redirect()->route('surat.cetak', $surat);
    }

    public function pindah(Siswa $siswa): View
    {
        return view('surat.pindah', compact('siswa'));
    }

    public function simpanPindah(Request $request, Siswa $siswa): RedirectResponse
    {
        if ($siswa->status !== 'aktif') {
            return back()->with('gagal', 'Surat pindah hanya untuk siswa berstatus aktif. Surat yang sudah dibuat bisa dicetak ulang dari menu Surat.');
        }
        $data = $request->validate([
            'sekolah_tujuan' => 'required|string|max:255',
            'alasan' => 'required|string|max:255',
            'ubah_status' => 'nullable|boolean',
        ]);

        $surat = DB::transaction(function () use ($siswa, $data, $request) {
            if ($request->boolean('ubah_status')) {
                $siswa->update(['status' => 'pindah']); // akun login ikut nonaktif lewat PunyaAkun
            }

            return Surat::catat([
                'arah' => 'keluar',
                'tanggal' => today()->toDateString(),
                'pihak' => $data['sekolah_tujuan'],
                'perihal' => "Surat keterangan pindah sekolah a.n. {$siswa->nama}",
                'keperluan' => $data['alasan'],
                'siswa_id' => $siswa->id,
                'jenis' => 'pindah',
            ]);
        });

        return redirect()->route('surat.cetak', $surat);
    }

    public function pindahMasuk(Siswa $siswa): View
    {
        $tahun = TahunAjaran::aktif();

        return view('surat.pindah-masuk', ['siswa' => $siswa, 'kelas' => $tahun ? $siswa->kelasPada($tahun) : null]);
    }

    public function simpanPindahMasuk(Request $request, Siswa $siswa): RedirectResponse
    {
        if ($siswa->status !== 'aktif') {
            return back()->with('gagal', 'Surat pindah masuk hanya untuk siswa berstatus aktif.');
        }
        if (Surat::where(['siswa_id' => $siswa->id, 'jenis' => 'masuk'])->exists()) {
            return back()->with('gagal', 'Siswa ini sudah punya surat pindah masuk. Cetak ulang dari menu Surat.');
        }
        $data = $request->validate(['sekolah_asal' => 'required|string|max:255', 'nomor_surat_asal' => 'nullable|string|max:100']);
        $surat = Surat::catat([
            'arah' => 'keluar',
            'tanggal' => today()->toDateString(),
            'pihak' => $data['sekolah_asal'],
            'perihal' => "Surat keterangan pindah masuk a.n. {$siswa->nama}",
            'keperluan' => $data['nomor_surat_asal'] ?? null, // untuk surat pindah masuk: nomor surat pindah dari sekolah asal
            'siswa_id' => $siswa->id,
            'jenis' => 'masuk',
        ]);

        return redirect()->route('surat.cetak', $surat);
    }

    public function cetak(Surat $surat): View
    {
        abort_unless($surat->siswa_id, 404);
        $tahun = TahunAjaran::where('tahun_mulai', $surat->tanggal->year - ($surat->tanggal->month < 7 ? 1 : 0))->first();

        return view('surat.cetak', ['surat' => $surat, 'tahun' => $tahun, 'kelas' => $tahun ? $surat->siswa->kelasPada($tahun) : null]);
    }
}
