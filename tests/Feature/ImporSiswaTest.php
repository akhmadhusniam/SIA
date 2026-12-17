<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class ImporSiswaTest extends TestCase
{
    use RefreshDatabase;

    private const JUDUL = ['NIS', 'NISN', 'Nama', 'L/P', 'Tempat Lahir', 'Tanggal Lahir', 'Alamat', 'Nama Wali', 'Telepon Wali', 'Kelas'];

    private Kelas $kelas;

    protected function setUp(): void
    {
        parent::setUp();
        $tahun = TahunAjaran::create(['tahun_mulai' => 2026, 'aktif' => true]);
        $this->kelas = Kelas::create(['tahun_ajaran_id' => $tahun->id, 'nama' => '1A', 'tingkat' => 1, 'wali_guru_id' => Guru::factory()->create()->id]);
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
    }

    private function baris(array $ubah = []): array
    {
        return array_replace(['5001', '0191234567', 'Budi Santoso', 'L', 'Bandung', '25/03/2019', 'Jl. Mawar 1', 'Andi Santoso', '081234567890', '1A'], $ubah);
    }

    private function impor(array ...$baris): TestResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'uji');
        $writer = new Writer;
        $writer->openToFile($path);
        foreach ($baris as $b) {
            $writer->addRow(Row::fromValuesWithStyles($b, null, [5 => (new Style)->setFormat('dd/mm/yyyy')]));
        }
        $writer->close();

        return $this->post(route('siswa.impor'), ['berkas' => new UploadedFile($path, 'siswa.xlsx', test: true)]);
    }

    private function pesan(): array
    {
        return session('errors')->get('berkas');
    }

    public function test_impor_menyimpan_siswa_dan_memasukkan_ke_kelas(): void
    {
        $this->impor(self::JUDUL, $this->baris(), $this->baris([0 => '5002', 1 => '', 3 => 'perempuan', 8 => '', 9 => '']))
            ->assertSessionHasNoErrors()->assertRedirect(route('siswa.index'));

        $budi = Siswa::firstWhere('nis', '5001');
        $this->assertSame('2019-03-25', $budi->tanggal_lahir->toDateString());
        $this->assertSame('0191234567', $budi->nisn);
        $this->assertSame([$this->kelas->id], $budi->kelas()->pluck('kelas.id')->all());

        $kedua = Siswa::firstWhere('nis', '5002');
        $this->assertSame(['P', null, null], [$kedua->jenis_kelamin, $kedua->nisn, $kedua->telepon_wali]);
        $this->assertSame(0, $kedua->kelas()->count());
        $this->assertStringContainsString('1 di antaranya belum punya kelas', session('sukses'));
    }

    public function test_agama_dan_nama_orang_tua_ikut_diimpor(): void
    {
        $judul = [...self::JUDUL, 'Agama', 'Nama Ayah', 'Nama Ibu', 'Pekerjaan Ayah', 'Pekerjaan Ibu'];
        $this->impor($judul, $this->baris([10 => 'islam', 11 => 'Andi Santoso', 12 => 'Sari Wulan']), $this->baris([0 => '5002', 1 => '', 10 => 'Lainnya']))
            ->assertSessionHasErrors('berkas');
        $this->assertSame(['Baris 3: Agama yang dipilih tidak valid.'], $this->pesan());

        $this->impor($judul, $this->baris([10 => 'islam', 11 => 'Andi Santoso', 12 => 'Sari Wulan', 13 => 'Petani', 14 => 'Pedagang']), $this->baris([0 => '5002', 1 => '', 10 => '']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('siswa', ['nis' => '5001', 'agama' => 'Islam', 'nama_ayah' => 'Andi Santoso', 'nama_ibu' => 'Sari Wulan', 'pekerjaan_ayah' => 'Petani', 'pekerjaan_ibu' => 'Pedagang']);
        $this->assertDatabaseHas('siswa', ['nis' => '5002', 'agama' => null, 'nama_ayah' => null, 'pekerjaan_ayah' => null]);
    }

    public function test_sel_angka_dan_tanggal_excel_dibaca_dengan_benar(): void
    {
        $this->impor(self::JUDUL, $this->baris([0 => 5001, 1 => 191234567, 5 => new \DateTimeImmutable('2019-03-05'), 8 => 81234567890]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('siswa', ['nis' => '5001', 'nisn' => '0191234567', 'tanggal_lahir' => '2019-03-05', 'telepon_wali' => '081234567890']);
    }

    public function test_satu_baris_salah_membatalkan_semuanya_dan_menyebut_nomor_baris(): void
    {
        Siswa::factory()->create(['nis' => '4000']);

        $this->impor(
            self::JUDUL,
            $this->baris(),
            array_fill(0, 10, ''),
            $this->baris([0 => '5001', 1 => '']),           // baris 4: NIS ganda di berkas
            $this->baris([0 => '4000', 1 => '']),           // baris 5: NIS sudah ada
            $this->baris([0 => '5003', 1 => '', 5 => '31/02/2019', 9 => '9Z']),
        )->assertSessionHasErrors('berkas');

        $this->assertSame([
            'Baris 4: NIS 5001 sama dengan baris 2.',
            'Baris 5: NIS sudah dipakai.',
            'Baris 6: Format tanggal lahir tidak valid.',
            'Baris 6: Kelas 9Z tidak ada di tahun ajaran aktif.',
        ], $this->pesan());
        $this->assertSame(1, Siswa::count());
    }

    public function test_berkas_yang_tidak_sesuai_ditolak(): void
    {
        $this->impor(['NIS', 'Nama'], ['1', 'Budi'])->assertSessionHasErrors('berkas');
        $this->assertStringContainsString('L/P, Tempat Lahir', $this->pesan()[0]);

        $this->impor(self::JUDUL)->assertSessionHasErrors('berkas');
        $this->assertSame(['Berkas tidak berisi data siswa.'], $this->pesan());

        $this->post(route('siswa.impor'), ['berkas' => UploadedFile::fake()->createWithContent('siswa.xlsx', 'bukan excel')])->assertSessionHasErrors('berkas');
        $this->assertStringContainsString('tidak bisa dibaca', $this->pesan()[0]);

        $this->post(route('siswa.impor'), ['berkas' => UploadedFile::fake()->create('siswa.csv')])->assertSessionHasErrors('berkas');
        $this->assertSame(0, Siswa::count());
    }

    public function test_template_memuat_judul_yang_dikenali_dan_bisa_diunggah_kosong(): void
    {
        $this->get(route('siswa.impor'))->assertOk()->assertSee('1A');
        $path = $this->get(route('siswa.impor.template'))->assertOk()->assertDownload('template-impor-siswa.xlsx')->baseResponse->getFile()->getPathname();

        $reader = new Reader;
        $reader->open($path);
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $this->assertSame(['NIS', 'NISN', 'Nama', 'L/P', 'Agama', 'Tempat Lahir', 'Tanggal Lahir', 'Alamat', 'Nama Ayah', 'Pekerjaan Ayah', 'Nama Ibu', 'Pekerjaan Ibu', 'Nama Wali', 'Telepon Wali', 'Kelas'], $row->toArray());
                break;
            }
        }
        $reader->close();

        $this->post(route('siswa.impor'), ['berkas' => new UploadedFile($path, 'siswa.xlsx', test: true)]);
        $this->assertSame(['Berkas tidak berisi data siswa.'], $this->pesan());
    }

    public function test_hanya_admin_yang_bisa_mengimpor(): void
    {
        $this->flushSession();
        $this->actingAs(User::factory()->create(['role' => Role::Kepsek]));

        $this->get(route('siswa.impor'))->assertForbidden();
        $this->impor(self::JUDUL, $this->baris())->assertForbidden();
    }
}
