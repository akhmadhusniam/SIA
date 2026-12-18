<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\LogKeuangan;
use App\Models\Tagihan;
use App\Models\TahunAjaran;
use App\Support\Excel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TagihanController extends Controller
{
    public function index(Request $request): View|BinaryFileResponse|RedirectResponse
    {
        $f = $request->validate([
            'q' => 'nullable|string|max:100',
            'kelas_id' => 'nullable|integer',
            'status' => 'nullable|in:belum,lunas,menunggak',
        ]);
        $query = Tagihan::query()
            ->when($f['q'] ?? null, fn ($q, $cari) => $q->whereHas('siswa', fn ($s) => $s->cari($cari)))
            ->when($f['kelas_id'] ?? null, fn ($q, $id) => $q->whereHas('siswa.kelas', fn ($k) => $k->where('kelas.id', $id)));
        $surat = $request->boolean('surat');
        match ($surat ? 'menunggak' : $f['status'] ?? null) {
            'belum' => $query->belumLunas(),
            'menunggak' => $query->belumLunas()->where('jatuh_tempo', '<', today()->toDateString()),
            'lunas' => $query->lunas(),
            null => null,
        };

        $totalSisa = Tagihan::totalSisa(clone $query);
        $query->denganTerbayar()->orderByDesc('periode')->orderBy('siswa_id');

        if ($surat || $request->boolean('ekspor')) {
            $tagihan = $query->with(['siswa.kelas' => fn ($q) => $q->whereRelation('tahunAjaran', 'aktif', true)])->get();
        }

        if ($surat) {
            if ($tagihan->isEmpty()) {
                return redirect()->route('tagihan.index', $request->except('surat'))->with('gagal', 'Tidak ada tunggakan yang cocok dengan saringan ini.');
            }

            // Diurutkan per kelas supaya mudah dibagikan lewat wali kelas.
            return view('tagihan.surat', ['tagihan' => $tagihan
                ->sortBy(fn (Tagihan $t) => [$t->siswa->kelas->first()?->nama, $t->siswa->nama, $t->periode])->groupBy('siswa_id')]);
        }

        if ($request->boolean('ekspor')) {
            return Excel::unduh('tagihan', ['NIS', 'Nama', 'Kelas', 'Jenis', 'Periode', 'Jatuh Tempo', 'Nominal', 'Terbayar', 'Sisa'], $tagihan->map(fn (Tagihan $t) => [
                $t->siswa->nis, $t->siswa->nama, $t->siswa->kelas->first()?->nama, $t->jenis, $t->periode, $t->jatuh_tempo, $t->nominal, $t->terbayar, $t->sisa,
            ]));
        }

        return view('tagihan.index', [
            'totalSisa' => $totalSisa,
            'tagihan' => $query->with('siswa')->paginate(25)->withQueryString(),
            'kelas' => Kelas::where('tahun_ajaran_id', TahunAjaran::aktif()?->id)->orderBy('nama')->pluck('nama', 'id'),
        ]);
    }

    /** Membuat tagihan untuk siswa aktif di kelas terpilih; yang sudah punya tagihan sama dilewati. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kelas' => 'required|array',
            'kelas.*' => 'integer|exists:kelas,id',
            'jenis' => 'required|string|max:50',
            'periode' => 'required|date_format:Y-m',
            'nominal' => 'required|integer|between:1,1000000000',
            'jatuh_tempo' => 'required|date_format:Y-m-d',
        ]);

        $siswaIds = DB::table('kelas_siswa')->join('siswa', 'siswa.id', '=', 'kelas_siswa.siswa_id')
            ->whereIn('kelas_id', $data['kelas'])->where('siswa.status', 'aktif')->distinct()->pluck('siswa.id');
        $sudahAda = Tagihan::whereIn('siswa_id', $siswaIds)
            ->where(['jenis' => $data['jenis'], 'periode' => $data['periode']])->pluck('siswa_id');
        $baru = $siswaIds->diff($sudahAda);

        DB::transaction(function () use ($baru, $data) {
            $baru->chunk(500)->each(fn ($ids) => Tagihan::insert($ids->map(fn ($id) => [
                'siswa_id' => $id,
                'jenis' => $data['jenis'],
                'periode' => $data['periode'],
                'nominal' => $data['nominal'],
                'jatuh_tempo' => $data['jatuh_tempo'],
                'created_at' => now(),
                'updated_at' => now(),
            ])->values()->all()));
            if ($baru->isNotEmpty()) {
                LogKeuangan::catat('Tagihan dibuat', "{$baru->count()} tagihan {$data['jenis']} {$data['periode']}, jatuh tempo ".Carbon::parse($data['jatuh_tempo'])->format('d/m/Y').', nominal per siswa', $data['nominal']);
            }
        });

        return back()->with('sukses', "{$baru->count()} tagihan dibuat, {$sudahAda->count()} dilewati karena sudah ada.");
    }

    public function show(int $tagihan): View
    {
        return view('tagihan.show', [
            'tagihan' => Tagihan::denganTerbayar()->with('siswa', 'pembayaran.petugas')->findOrFail($tagihan),
        ]);
    }

    /** Mengubah nominal, misalnya untuk keringanan. */
    public function update(Request $request, int $tagihan): RedirectResponse
    {
        $data = $request->validate(['nominal' => 'required|integer|between:1,1000000000', 'jatuh_tempo' => 'required|date_format:Y-m-d']);

        DB::transaction(function () use ($tagihan, $data) {
            $terkunci = Tagihan::kunci($tagihan);
            if ($data['nominal'] < $terkunci->terbayar) {
                throw ValidationException::withMessages(['nominal' => 'Nominal tidak boleh kurang dari yang sudah dibayar.']);
            }
            $terkunci->fill($data);
            if ($terkunci->isDirty()) {
                $lama = $terkunci->getOriginal();
                LogKeuangan::catat('Tagihan diubah', self::uraianLog($terkunci).': nominal '.self::rupiah($lama['nominal']).' menjadi '.self::rupiah($terkunci->nominal)
                    .', jatuh tempo '.$lama['jatuh_tempo']->format('d/m/Y').' menjadi '.$terkunci->jatuh_tempo->format('d/m/Y'), $terkunci->nominal);
                $terkunci->save();
            }
        });

        return back()->with('sukses', 'Tagihan diperbarui.');
    }

    public function destroy(Tagihan $tagihan): RedirectResponse
    {
        // Tagihan yang sudah dibayar ditolak foreign key; log ikut batal bersama transaksinya.
        DB::transaction(function () use ($tagihan) {
            LogKeuangan::catat('Tagihan dihapus', self::uraianLog($tagihan), $tagihan->nominal);
            $tagihan->delete();
        });

        return redirect()->route('tagihan.index')->with('sukses', 'Tagihan dihapus.');
    }

    private static function uraianLog(Tagihan $tagihan): string
    {
        return "{$tagihan->jenis} {$tagihan->periode} {$tagihan->siswa->nama} ({$tagihan->siswa->nis})";
    }

    private static function rupiah(int $nilai): string
    {
        return 'Rp '.number_format($nilai, 0, ',', '.');
    }
}
