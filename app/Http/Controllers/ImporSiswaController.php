<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Common\Exception\OpenSpoutException;
use OpenSpout\Reader\XLSX\Options as OpsiBaca;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Options as OpsiTulis;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImporSiswaController extends Controller
{
    public const KOLOM = [
        'nis' => 'NIS', 'nisn' => 'NISN', 'nama' => 'Nama', 'jenis_kelamin' => 'L/P', 'agama' => 'Agama', 'tempat_lahir' => 'Tempat Lahir',
        'tanggal_lahir' => 'Tanggal Lahir', 'alamat' => 'Alamat', 'nama_ayah' => 'Nama Ayah', 'pekerjaan_ayah' => 'Pekerjaan Ayah', 'nama_ibu' => 'Nama Ibu', 'pekerjaan_ibu' => 'Pekerjaan Ibu', 'nama_wali' => 'Nama Wali', 'telepon_wali' => 'Telepon Wali', 'kelas' => 'Kelas',
    ];

    // Agama serta nama dan pekerjaan ayah/ibu ditambahkan belakangan; template lama tanpa kolom itu tetap diterima.
    private const OPSIONAL = ['nisn', 'agama', 'nama_ayah', 'pekerjaan_ayah', 'nama_ibu', 'pekerjaan_ibu', 'telepon_wali', 'kelas'];

    // shortcut: baris divalidasi satu per satu dalam satu request, pindahkan ke queue jika perlu lebih dari 1000 siswa per berkas.
    private const MAKS_BARIS = 1000;

    private const MAKS_PESAN = 50;

    public function form(): View
    {
        $tahun = TahunAjaran::aktif();

        return view('siswa.impor', [
            'tahun' => $tahun,
            'kelas' => Kelas::where('tahun_ajaran_id', $tahun?->id)->orderBy('nama')->pluck('nama'),
            'maksBaris' => self::MAKS_BARIS,
        ]);
    }

    /** Semua sel template berformat teks, supaya Excel tidak membuang nol di depan atau menukar hari dan bulan. */
    public function template(): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'sims');
        $opsi = new OpsiTulis;
        $opsi->setColumnWidthForRange(18, 1, count(self::KOLOM));
        $teks = (new Style)->setFormat('@');
        $barisKosong = new Row(array_map(fn () => new StringCell('', $teks), array_values(self::KOLOM)));

        $writer = new Writer($opsi);
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(array_values(self::KOLOM), (new Style)->setFontBold()));
        $writer->addRows(array_fill(0, 500, $barisKosong));
        $writer->close();

        return response()->download($path, 'template-impor-siswa.xlsx')->deleteFileAfterSend();
    }

    /** Semua baris disimpan atau tidak sama sekali, supaya berkas yang sudah diperbaiki bisa diunggah ulang. */
    public function store(Request $request): RedirectResponse
    {
        $request->validate(['berkas' => 'required|file|extensions:xlsx|max:5120']);
        $tahun = TahunAjaran::aktif();
        $kelas = Kelas::where('tahun_ajaran_id', $tahun?->id)->pluck('id', 'nama')->mapWithKeys(fn ($id, $nama) => [Str::lower($nama) => $id]);
        $aturan = SiswaController::aturan();
        $siap = $galat = $terlihat = [];

        foreach ($this->baca($request->file('berkas')->getRealPath()) as $nomor => $baris) {
            $validator = Validator::make([...$baris, 'status' => 'aktif'], $aturan);
            $pesan = $validator->errors()->all();

            foreach (['nis', 'nisn'] as $kunci) {
                $nilai = Str::lower((string) $baris[$kunci]);
                if ($nilai !== '' && isset($terlihat[$kunci][$nilai])) {
                    $pesan[] = self::KOLOM[$kunci]." {$baris[$kunci]} sama dengan baris {$terlihat[$kunci][$nilai]}.";
                }
                $terlihat[$kunci][$nilai] ??= $nomor;
            }

            $kelasId = $baris['kelas'] === null ? null : $kelas[Str::lower($baris['kelas'])] ?? false;
            if ($kelasId === false) {
                $pesan[] = "Kelas {$baris['kelas']} tidak ada di tahun ajaran aktif.";
            }

            array_push($galat, ...array_map(fn ($p) => "Baris {$nomor}: {$p}", $pesan));
            if (! $pesan) {
                $siap[] = [$validator->validated(), $kelasId];
            }
        }

        if ($galat) {
            $sisa = count($galat) - self::MAKS_PESAN;
            throw ValidationException::withMessages(['berkas' => [
                ...array_slice($galat, 0, self::MAKS_PESAN),
                ...($sisa > 0 ? ["Dan {$sisa} kesalahan lain."] : []),
            ]]);
        }

        DB::transaction(function () use ($siap, $tahun) {
            foreach ($siap as [$data, $kelasId]) {
                $siswa = Siswa::create($data);
                if ($kelasId) {
                    $siswa->kelas()->attach($kelasId, ['tahun_ajaran_id' => $tahun->id]);
                }
            }
        });

        $tanpaKelas = count(array_filter($siap, fn ($s) => ! $s[1]));

        return redirect()->route('siswa.index')->with('sukses', count($siap).' siswa diimpor.'
            .($tanpaKelas ? " {$tanpaKelas} di antaranya belum punya kelas; masukkan lewat menu Kelas." : ''));
    }

    /** @return array<int, array<string, ?string>> Baris berisi dari sheet pertama, dengan nomor baris Excel sebagai kunci. */
    private function baca(string $path): array
    {
        $opsi = new OpsiBaca;
        $opsi->SHOULD_PRESERVE_EMPTY_ROWS = true; // supaya nomor baris sama dengan di Excel
        $reader = new Reader($opsi);
        $posisi = null;
        $hasil = [];

        try {
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $nomor => $row) {
                    $sel = array_map($this->teks(...), $row->getCells());
                    if (! array_filter($sel, fn ($s) => $s !== null)) {
                        continue;
                    }
                    if ($posisi === null) {
                        $posisi = $this->posisiKolom($sel);

                        continue;
                    }
                    if (count($hasil) === self::MAKS_BARIS) {
                        throw ValidationException::withMessages(['berkas' => 'Maksimal '.self::MAKS_BARIS.' siswa per berkas. Bagi menjadi beberapa berkas.']);
                    }
                    $hasil[$nomor] = $this->rapikan(array_map(fn ($i) => $i === null ? null : $sel[$i] ?? null, $posisi), $row, $posisi);
                }
                break;
            }
        } catch (OpenSpoutException) {
            throw ValidationException::withMessages(['berkas' => 'Berkas tidak bisa dibaca. Pastikan berkas tidak rusak dan disimpan sebagai .xlsx.']);
        } finally {
            $reader->close();
        }

        return $hasil ?: throw ValidationException::withMessages(['berkas' => 'Berkas tidak berisi data siswa.']);
    }

    /** @return array<string, ?int> Kolom dicari dari judulnya, jadi urutannya bebas. */
    private function posisiKolom(array $judul): array
    {
        $judul = array_map(fn ($j) => Str::lower((string) $j), $judul);
        $posisi = array_map(fn ($nama) => ($i = array_search(Str::lower($nama), $judul, true)) === false ? null : $i, self::KOLOM);
        $hilang = array_diff_key(array_intersect_key(self::KOLOM, array_filter($posisi, is_null(...))), array_flip(self::OPSIONAL));
        if ($hilang) {
            throw ValidationException::withMessages(['berkas' => 'Judul kolom tidak ditemukan: '.implode(', ', $hilang).'. Gunakan template.']);
        }

        return $posisi;
    }

    private function teks(Cell $sel): ?string
    {
        $nilai = $sel instanceof FormulaCell ? $sel->getComputedValue() : $sel->getValue();
        $teks = match (true) {
            $nilai instanceof \DateTimeInterface => $nilai->format('Y-m-d'),
            is_float($nilai) && floor($nilai) === $nilai => sprintf('%.0f', $nilai), // hindari notasi 1.0E+15
            is_scalar($nilai) => Str::squish((string) $nilai),
            default => '',
        };

        return $teks === '' ? null : $teks;
    }

    /** Menyamakan penulisan yang lazim; yang tidak dikenali dibiarkan supaya ditolak validasi. */
    private function rapikan(array $baris, Row $row, array $posisi): array
    {
        // Sel bertipe angka kehilangan nol di depan: NISN tinggal 9 digit, telepon mulai dari 8.
        $angka = fn (string $kolom) => $posisi[$kolom] !== null && is_numeric($row->getCellAtIndex($posisi[$kolom])?->getValue())
            && ! is_string($row->getCellAtIndex($posisi[$kolom])->getValue());
        if ($angka('nisn') && strlen($baris['nisn']) === 9) {
            $baris['nisn'] = '0'.$baris['nisn'];
        }
        if ($angka('telepon_wali') && str_starts_with($baris['telepon_wali'], '8')) {
            $baris['telepon_wali'] = '0'.$baris['telepon_wali'];
        }

        $baris['jenis_kelamin'] = match (Str::lower((string) $baris['jenis_kelamin'])) {
            'l', 'laki-laki', 'laki laki' => 'L',
            'p', 'perempuan' => 'P',
            default => $baris['jenis_kelamin'],
        };

        $agama = collect(Siswa::AGAMA)->first(fn ($a) => Str::lower($a) === Str::lower((string) $baris['agama']));
        $baris['agama'] = $agama ?? $baris['agama'];

        // Urutan Indonesia: hari/bulan/tahun.
        if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', (string) $baris['tanggal_lahir'], $t)) {
            $baris['tanggal_lahir'] = sprintf('%d-%02d-%02d', $t[3], $t[2], $t[1]);
        }

        return $baris;
    }
}
