<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Absensi;
use App\Models\CatatanRapor;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Kokurikuler;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\Pembayaran;
use App\Models\Pengajaran;
use App\Models\Pengumuman;
use App\Models\Siswa;
use App\Models\Surat;
use App\Models\Tagihan;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;
use ZipArchive;

class AdministrasiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kepsek;

    private Guru $wali;

    private TahunAjaran $tahun;

    private Kelas $kelas;

    private Siswa $siswa;

    private Pengajaran $pengajaran;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-10-15 08:00');
        Storage::fake('local');

        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $this->kepsek = User::factory()->create(['role' => Role::Kepsek]);
        $this->wali = Guru::factory()->for(User::factory()->state(['role' => Role::Guru]))->create();
        $this->tahun = TahunAjaran::create(['tahun_mulai' => 2026, 'semester_aktif' => 1, 'aktif' => true]);
        $this->kelas = Kelas::create(['tahun_ajaran_id' => $this->tahun->id, 'nama' => '6A', 'tingkat' => 6, 'wali_guru_id' => $this->wali->id])->fresh();
        $this->siswa = Siswa::factory()->for(User::factory()->state(['role' => Role::Siswa]))->create(['nama' => '=1+1']);
        $this->kelas->siswa()->attach($this->siswa, ['tahun_ajaran_id' => $this->tahun->id]);
        $mapel = Mapel::create(['kode' => 'MTK', 'nama' => 'Matematika', 'kkm' => 70, 'urutan' => 1]);
        $this->pengajaran = $this->kelas->pengajaran()->create(['mapel_id' => $mapel->id, 'guru_id' => $this->wali->id]);
    }

    /** Sesi baru per user; middleware auth.session menolak sesi yang berganti pemilik. */
    public function actingAs($user, $guard = null)
    {
        $this->flushSession();

        return parent::actingAs($user, $guard);
    }

    private function isiExcel(TestResponse $respons): array
    {
        $reader = new Reader;
        $reader->open($respons->assertOk()->baseResponse->getFile()->getPathname());
        $hasil = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $hasil[] = $row->toArray();
            }
        }
        $reader->close();

        return $hasil;
    }

    public function test_siswa_hanya_melihat_rapor_yang_sudah_terbit(): void
    {
        $rapor = route('rapor.show', [$this->siswa, $this->tahun, 1]);
        $terbit = fn (User $user, int $nilai, int $semester = 1) => $this->actingAs($user)->put(route('rapor.terbit', [$this->kelas, $semester]), ['terbit' => $nilai]);

        $this->actingAs($this->siswa->user)->get($rapor)->assertForbidden();
        $this->get(route('dashboard'))->assertSee('Semester 1 belum terbit');

        $terbit($this->siswa->user, 1)->assertForbidden();
        $terbit($this->kepsek, 1)->assertForbidden();
        $terbit($this->wali->user, 1, 2)->assertForbidden(); // bukan semester aktif
        $terbit($this->wali->user, 1)->assertSessionHas('sukses');

        $this->actingAs($this->siswa->user)->get($rapor)->assertOk();
        $this->get(route('rapor.show', [$this->siswa, $this->tahun, 2]))->assertForbidden();

        $terbit($this->wali->user, 0)->assertSessionHas('sukses');
        $this->actingAs($this->siswa->user)->get($rapor)->assertForbidden();
    }

    public function test_nilai_dan_catatan_terkunci_untuk_guru_selama_rapor_terbit(): void
    {
        $this->kelas->update(['rapor_terbit_1' => now()]);
        $isi = fn (User $user) => $this->actingAs($user)->put(route('nilai.update', [$this->pengajaran, 1]), ['nilai' => [$this->siswa->id => ['harian' => 90]]]);

        $isi($this->wali->user)->assertForbidden();
        $this->put(route('rapor.catatan', [$this->siswa, $this->tahun, 1]), ['catatan' => 'x'])->assertForbidden();
        $isi($this->admin)->assertSessionHas('sukses');
        $this->actingAs($this->wali->user)->get(route('rapor.index'))->assertOk()->assertSee('0/1 mapel lengkap')->assertSee('Tarik kembali');
    }

    public function test_pengaturan_sekolah_dipakai_di_kop_dan_nomor_surat(): void
    {
        $data = ['nama' => 'SD Harapan', 'kode' => 'SDH', 'alamat' => 'Jl. Melati 5', 'kota' => 'Malang', 'telepon' => '', 'kepala' => 'Siti Aminah', 'kepala_nip' => ''];

        $this->actingAs($this->kepsek)->put(route('pengaturan.update'), $data)->assertForbidden();
        $this->actingAs($this->admin)->put(route('pengaturan.update'), $data)->assertSessionHas('sukses');
        $this->get(route('pengaturan.index'))->assertOk()->assertSee('SD Harapan');

        $this->post(route('surat.keterangan', $this->siswa), ['keperluan' => 'beasiswa']);
        $surat = Surat::sole();
        $this->assertSame('001/SDH/X/2026', $surat->nomor_surat);
        $this->get(route('surat.cetak', $surat))->assertSee('SD Harapan')->assertSee('Siti Aminah')->assertSee('Malang');
    }

    public function test_scan_surat_tersimpan_privat_dan_berkas_lama_diganti(): void
    {
        $this->actingAs($this->admin);
        $surat = ['arah' => 'masuk', 'nomor_surat' => 'X/1', 'tanggal' => '2026-10-15', 'pihak' => 'Dinas', 'perihal' => 'Undangan'];

        $this->post(route('surat.store'), [...$surat, 'berkas' => UploadedFile::fake()->createWithContent('a.php', '<?php echo 1;')])->assertSessionHasErrors('berkas');
        $this->assertSame(0, Surat::count());

        $this->post(route('surat.store'), [...$surat, 'berkas' => UploadedFile::fake()->createWithContent('scan.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='))])->assertSessionHasNoErrors();
        $lama = Surat::sole()->berkas;
        Storage::disk('local')->assertExists($lama);

        $this->put(route('surat.update', Surat::sole()), $surat)->assertSessionHasNoErrors();
        $this->assertSame($lama, Surat::sole()->berkas); // tanpa berkas baru, scan tetap

        $this->put(route('surat.update', Surat::sole()), [...$surat, 'berkas' => UploadedFile::fake()->createWithContent('baru.pdf', "%PDF-1.4\n%%EOF")])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($lama);

        $url = route('surat.berkas', Surat::sole());
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->kepsek)->get($url)->assertOk();
        $this->actingAs($this->wali->user)->get($url)->assertForbidden();
    }

    public function test_ekspor_excel_sesuai_data_dan_teks_tidak_menjadi_rumus(): void
    {
        $tagihan = Tagihan::create(['siswa_id' => $this->siswa->id, 'jenis' => 'SPP', 'periode' => '2026-10', 'nominal' => 100000, 'jatuh_tempo' => '2026-10-10']);
        foreach ([30000, 20000] as $jumlah) {
            $this->actingAs($this->admin)->post(route('pembayaran.store', $tagihan), ['tanggal' => '2026-10-15', 'jumlah' => $jumlah, 'metode' => 'tunai']);
        }
        $this->put(route('pembayaran.batal', Pembayaran::latest('id')->first()), ['alasan_batal' => 'salah']);
        $this->put(route('absensi.store', $this->kelas), ['tanggal' => '2026-10-15', 'status' => [$this->siswa->id => 'S']]);

        $this->actingAs($this->kepsek);
        [, $siswa] = $this->isiExcel($this->get(route('siswa.index', ['ekspor' => 1])));
        $this->assertSame([$this->siswa->nis, '=1+1', $this->siswa->agama, $this->siswa->pekerjaan_ibu, '6A', 'Aktif'], [$siswa[0], $siswa[2], $siswa[4], $siswa[11], $siswa[14], $siswa[15]]);
        $this->assertSame($this->siswa->tanggal_lahir->toDateString(), $siswa[6]->format('Y-m-d'));

        [, $t] = $this->isiExcel($this->get(route('tagihan.index', ['ekspor' => 1, 'status' => 'belum'])));
        $this->assertSame([100000, 30000, 70000], array_slice($t, 6, 3));
        $this->assertCount(1, $this->isiExcel($this->get(route('tagihan.index', ['ekspor' => 1, 'status' => 'lunas']))));

        $bayar = $this->isiExcel($this->get(route('pembayaran.index', ['ekspor' => 1])));
        $this->assertSame([[30000, 0], [0, 20000]], [array_slice($bayar[1], 8, 2), array_slice($bayar[2], 8, 2)]);

        // Oktober 2026: 27 hari Senin-Sabtu, tanpa hari libur.
        $this->assertSame([$this->siswa->nis, '=1+1', 0, 1, 0, 0, 27], $this->isiExcel($this->get(route('absensi.rekap', ['ekspor' => 1])))[1]);
    }

    public function test_kelulusan_massal_hanya_untuk_tingkat_enam(): void
    {
        $this->actingAs($this->admin)->post(route('kelas.lulus', $this->kelas))->assertSessionHas('sukses');
        $this->assertSame('lulus', $this->siswa->fresh()->status);
        $this->assertFalse($this->siswa->user->fresh()->aktif);

        $this->kelas->update(['tingkat' => 5]);
        $this->post(route('kelas.lulus', $this->kelas))->assertForbidden();
    }

    public function test_cadangan_berisi_database_dan_scan_serta_hanya_untuk_admin(): void
    {
        Storage::disk('local')->put('surat/scan.pdf', 'isi');

        $this->actingAs($this->kepsek)->post(route('pengaturan.cadangan'))->assertForbidden();
        $path = $this->actingAs($this->admin)->post(route('pengaturan.cadangan'))->assertOk()->baseResponse->getFile()->getPathname();

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));
        $this->assertStringContainsString('CREATE TABLE `siswa`', $zip->getFromName('database.sql'));
        $this->assertSame('isi', $zip->getFromName('surat/scan.pdf'));
        $zip->close();

        config(['sekolah.mysqldump' => 'tidak-ada']);
        $this->post(route('pengaturan.cadangan'))->assertSessionHas('gagal');
    }

    public function test_rapor_sekelas_satu_halaman_per_siswa_dan_hanya_untuk_wali(): void
    {
        $lain = Siswa::factory()->create(['nama' => 'Budi', 'agama' => 'Buddha', 'nama_ayah' => 'Ayah Budi', 'nama_ibu' => 'Ibu Budi', 'pekerjaan_ayah' => 'Nelayan', 'pekerjaan_ibu' => 'Guru']);
        $this->siswa->update(['agama' => null, 'nama_ayah' => null, 'nama_ibu' => null, 'pekerjaan_ayah' => null, 'pekerjaan_ibu' => null]);
        $this->kelas->siswa()->attach($lain, ['tahun_ajaran_id' => $this->tahun->id]);
        $kunci = ['tahun_ajaran_id' => $this->tahun->id, 'semester' => 1];
        CatatanRapor::create([...$kunci, 'siswa_id' => $lain->id, 'catatan' => 'Rajin membaca']);
        Nilai::create([...$kunci, 'siswa_id' => $lain->id, 'mapel_id' => $this->pengajaran->mapel_id, 'harian' => 80, 'sts' => 80, 'sas' => 80]);
        Absensi::create(['siswa_id' => $lain->id, 'tanggal' => '2026-09-01', 'status' => 'S', 'dicatat_oleh' => $this->admin->id]);
        Absensi::create(['siswa_id' => $lain->id, 'tanggal' => '2027-02-01', 'status' => 'S', 'dicatat_oleh' => $this->admin->id]); // semester 2

        $isi = $this->actingAs($this->wali->user)->get(route('rapor.kelas', [$this->kelas, 1]))->assertOk()->getContent();
        $this->assertSame(2, substr_count($isi, 'LAPORAN HASIL BELAJAR'));
        $this->assertStringContainsString('=1+1', $isi);
        // Rapor Budi berisi nilai, catatan, dan absensinya sendiri; rapor siswa lain tidak.
        [, $raporSiswa, $raporBudi] = explode('LAPORAN HASIL BELAJAR', $isi);
        $this->assertStringContainsString('Rajin membaca', $raporBudi);
        $this->assertStringContainsString('Agama</td><td>: Buddha', $raporBudi);
        $this->assertStringContainsString('Nama ayah</td><td>: Ayah Budi</td><td>Nama ibu</td><td>: Ibu Budi', $raporBudi);
        $this->assertStringContainsString('Pekerjaan ayah</td><td>: Nelayan</td><td>Pekerjaan ibu</td><td>: Guru', $raporBudi);
        $this->assertStringContainsString('Agama</td><td>: -', $raporSiswa);
        $this->assertStringContainsString('Pekerjaan ayah</td><td>: -</td><td>Pekerjaan ibu</td><td>: -', $raporSiswa);
        $this->assertStringNotContainsString('Rajin membaca', $raporSiswa);
        $this->assertMatchesRegularExpression('/Sakit<\/td><td class="angka">1 hari/', $raporBudi);
        $this->assertMatchesRegularExpression('/Sakit<\/td><td class="angka">0 hari/', $raporSiswa);
        $this->assertStringContainsString('>80<', $raporBudi);

        $guruLain = Guru::factory()->for(User::factory()->state(['role' => Role::Guru]))->create();
        $this->kelas->pengajaran()->create(['mapel_id' => Mapel::create(['kode' => 'IPA', 'nama' => 'IPA', 'kkm' => 70, 'urutan' => 2])->id, 'guru_id' => $guruLain->id]);
        $this->actingAs($guruLain->user)->get(route('rapor.kelas', [$this->kelas, 1]))->assertForbidden();
        $kosong = Kelas::create(['tahun_ajaran_id' => $this->tahun->id, 'nama' => '6B', 'tingkat' => 6, 'wali_guru_id' => $this->wali->id]);
        $this->actingAs($this->admin)->get(route('rapor.kelas', [$kosong, 1]))->assertNotFound();
    }

    public function test_surat_tunggakan_hanya_memuat_tagihan_lewat_jatuh_tempo(): void
    {
        $tagihan = fn (Siswa $s, string $periode, string $tempo) => Tagihan::create(['siswa_id' => $s->id, 'jenis' => 'SPP', 'periode' => $periode, 'nominal' => 100000, 'jatuh_tempo' => $tempo]);
        $lunas = Siswa::factory()->create(['nama' => 'Siswa Lunas']);
        $this->kelas->siswa()->attach($lunas, ['tahun_ajaran_id' => $this->tahun->id]);
        $sebagian = $tagihan($this->siswa, '2026-08', '2026-08-10');
        $tagihan($this->siswa, '2026-09', '2026-09-10');
        $tagihan($this->siswa, '2026-10', '2026-10-20'); // belum jatuh tempo
        $dilunasi = $tagihan($lunas, '2026-09', '2026-09-10');
        foreach ([[$sebagian, 30000], [$dilunasi, 100000]] as [$t, $jumlah]) {
            $this->actingAs($this->admin)->post(route('pembayaran.store', $t), ['tanggal' => '2026-10-01', 'jumlah' => $jumlah, 'metode' => 'tunai'])->assertSessionHasNoErrors();
        }

        $isi = $this->actingAs($this->kepsek)->get(route('tagihan.index', ['surat' => 1, 'status' => 'lunas']))->assertOk()->getContent();
        $this->assertSame(1, substr_count($isi, 'PEMBERITAHUAN TUNGGAKAN'));
        $this->assertStringContainsString('SPP 2026-08', $isi);
        $this->assertStringNotContainsString('SPP 2026-10', $isi);
        $this->assertStringNotContainsString('Siswa Lunas', $isi);
        $this->assertStringContainsString('Rp 170.000', $isi);

        $this->get(route('tagihan.index', ['surat' => 1, 'q' => 'Siswa Lunas']))
            ->assertRedirect(route('tagihan.index', ['q' => 'Siswa Lunas']))->assertSessionHas('gagal');
    }

    public function test_pengumuman_terbaru_tampil_di_beranda_semua_peran(): void
    {
        $this->actingAs($this->wali->user)->post(route('pengumuman.store'), ['judul' => 'Coba', 'isi' => 'x'])->assertForbidden();
        $this->actingAs($this->admin)->post(route('pengumuman.store'), ['judul' => 'Libur semester', 'isi' => "Libur mulai 20 Desember.\n<b>Masuk</b> 5 Januari."])
            ->assertSessionHasNoErrors();
        $this->post(route('pengumuman.store'), ['judul' => '', 'isi' => ''])->assertSessionHasErrors(['judul', 'isi']);

        foreach ([$this->admin, $this->kepsek, $this->wali->user, $this->siswa->user] as $user) {
            $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Libur semester')->assertSee('&lt;b&gt;Masuk', false);
        }

        $pertama = Pengumuman::first();
        foreach (range(1, Pengumuman::DI_BERANDA) as $i) {
            $this->travel(1)->minutes();
            Pengumuman::create(['judul' => "Info $i", 'isi' => 'isi']);
        }
        $this->actingAs($this->siswa->user)->get(route('dashboard'))->assertSee('Info '.Pengumuman::DI_BERANDA)->assertDontSee('Libur semester');

        $this->actingAs($this->admin)->put(route('pengumuman.update', $pertama), ['judul' => 'Libur diubah', 'isi' => 'isi'])->assertSessionHasNoErrors();
        $this->assertSame('Libur diubah', $pertama->fresh()->judul);
        $this->delete(route('pengumuman.destroy', $pertama));
        $this->assertModelMissing($pertama);
    }

    public function test_leger_merekap_nilai_akhir_dan_ketidakhadiran(): void
    {
        $ipa = Mapel::create(['kode' => 'IPA', 'nama' => 'IPA', 'kkm' => 75, 'urutan' => 2]);
        $this->kelas->pengajaran()->create(['mapel_id' => $ipa->id, 'guru_id' => $this->wali->id]);
        $lain = Siswa::factory()->create(['nama' => 'Budi']);
        $this->kelas->siswa()->attach($lain, ['tahun_ajaran_id' => $this->tahun->id]);
        $kunci = ['tahun_ajaran_id' => $this->tahun->id, 'semester' => 1];
        Nilai::create([...$kunci, 'siswa_id' => $lain->id, 'mapel_id' => $this->pengajaran->mapel_id, 'harian' => 80, 'sts' => 80, 'sas' => 80]);
        Nilai::create([...$kunci, 'siswa_id' => $lain->id, 'mapel_id' => $ipa->id, 'harian' => 70, 'sts' => 70, 'sas' => 70]);
        Nilai::create([...$kunci, 'siswa_id' => $this->siswa->id, 'mapel_id' => $ipa->id, 'harian' => 90, 'sts' => null, 'sas' => 90]); // belum lengkap
        Nilai::create([...$kunci, 'siswa_id' => $lain->id, 'mapel_id' => $ipa->id, 'semester' => 2, 'harian' => 10, 'sts' => 10, 'sas' => 10]);
        foreach (['2026-09-01' => 'S', '2026-09-02' => 'A', '2026-09-03' => 'H', '2027-02-01' => 'I'] as $tanggal => $status) {
            Absensi::create(['siswa_id' => $lain->id, 'tanggal' => $tanggal, 'status' => $status, 'dicatat_oleh' => $this->admin->id]);
        }

        $baris = $this->isiExcel($this->actingAs($this->wali->user)->get(route('rapor.leger', [$this->kelas, 1, 'ekspor' => 1])));
        $this->assertSame(['No', 'NIS', 'Nama', 'MTK', 'IPA', 'Jumlah', 'Rata-rata', 'Sakit', 'Izin', 'Tanpa Keterangan'], $baris[0]);
        // Urut nama: "=1+1" sebelum "Budi"; teks berawalan "=" tetap teks.
        $this->assertSame(['=1+1', '', '', 0, '', 0, 0, 0], array_slice($baris[1], 2));
        $this->assertSame(['Budi', 80, 70, 150, 75, 1, 0, 1], array_slice($baris[2], 2));

        $this->get(route('rapor.leger', [$this->kelas, 1]))->assertOk()->assertSee('Rata-rata kelas')->assertSee('<td class="angka galat">70</td>', false);
        $this->actingAs($this->siswa->user)->get(route('rapor.leger', [$this->kelas, 1]))->assertForbidden();
    }

    public function test_ekstrakurikuler_dan_kenaikan_kelas_di_rapor(): void
    {
        $this->kelas->update(['tingkat' => 3]);
        $this->tahun->update(['semester_aktif' => 2]);
        $url = route('rapor.catatan', [$this->siswa, $this->tahun, 2]);
        $this->actingAs($this->wali->user)->put($url, ['catatan' => 'Baik', 'ekstrakurikuler' => "Pramuka: Baik\nTari: Sangat baik", 'naik' => '0'])->assertSessionHasNoErrors();
        $rapor = $this->get(route('rapor.show', [$this->siswa, $this->tahun, 2]))->assertOk();
        $rapor->assertSee("Pramuka: Baik\nTari: Sangat baik")->assertSee('tinggal di kelas 3')->assertSee('Keputusan akhir tahun');
        $baru = Kelas::create(['tahun_ajaran_id' => TahunAjaran::create(['tahun_mulai' => 2027, 'semester_aktif' => 1])->id, 'nama' => '4A', 'tingkat' => 4]);
        $this->actingAs($this->admin)->get(route('kelas.show', [$baru, 'asal' => $this->kelas->id]))->assertSee('Tinggal kelas');
        $this->get(route('kelas.show', $baru))->assertDontSee('Tinggal kelas</span>', false);
        $this->actingAs($this->wali->user);

        $this->put($url, ['catatan' => 'Baik', 'naik' => '1']);
        $this->get(route('rapor.show', [$this->siswa, $this->tahun, 2]))->assertSee('naik ke kelas 4');
        $this->put($url, ['catatan' => 'Baik', 'naik' => '']);
        $this->get(route('rapor.show', [$this->siswa, $this->tahun, 2]))->assertDontSee('ditetapkan:');

        // Semester 1 dan kelas 6 tidak punya keputusan kenaikan.
        $this->tahun->update(['semester_aktif' => 1]);
        $this->put(route('rapor.catatan', [$this->siswa, $this->tahun, 1]), ['catatan' => 'Baik', 'naik' => '1']);
        $this->assertNull(CatatanRapor::where('semester', 1)->value('naik'));
        $this->get(route('rapor.show', [$this->siswa, $this->tahun, 1]))->assertDontSee('Keputusan akhir tahun')->assertDontSee('ditetapkan:');
        $this->kelas->update(['tingkat' => 6]);
        $this->tahun->update(['semester_aktif' => 2]);
        $this->put($url, ['catatan' => 'Baik', 'naik' => '1']);
        $this->assertNull(CatatanRapor::where('semester', 2)->value('naik'));
    }

    public function test_kokurikuler_dinilai_wali_kelas_dan_tercetak_di_rapor(): void
    {
        $kegiatan = ['kelas_id' => $this->kelas->id, 'semester' => 1, 'judul' => 'Bank sampah', 'deskripsi' => 'Memilah sampah kelas.', 'dimensi' => ['kolaborasi', 'kesehatan']];
        $guruLain = Guru::factory()->for(User::factory()->state(['role' => Role::Guru]))->create();
        $this->actingAs($guruLain->user)->post(route('kokurikuler.store'), $kegiatan)->assertForbidden();
        $this->actingAs($this->kepsek)->post(route('kokurikuler.store'), $kegiatan)->assertForbidden();
        $this->actingAs($this->wali->user)->post(route('kokurikuler.store'), [...$kegiatan, 'dimensi' => ['terbang']])->assertSessionHasErrors('dimensi.0');
        $this->post(route('kokurikuler.store'), [...$kegiatan, 'semester' => 2])->assertForbidden(); // bukan semester berjalan
        $this->post(route('kokurikuler.store'), $kegiatan)->assertSessionHasNoErrors();
        $k = Kokurikuler::sole();

        $lain = Siswa::factory()->create();
        $this->put(route('kokurikuler.nilai', $k), ['nilai' => [$this->siswa->id => ['capaian' => ['kolaborasi' => 'XX']]]])->assertSessionHasErrors();
        $this->put(route('kokurikuler.nilai', $k), ['nilai' => [
            $this->siswa->id => ['capaian' => ['kolaborasi' => 'SB', 'kesehatan' => '', 'kreativitas' => 'BB'], 'catatan' => 'Rajin memilah'],
            $lain->id => ['capaian' => ['kolaborasi' => 'BB']], // bukan anggota kelas
        ]])->assertSessionHas('sukses', 'Penilaian tersimpan untuk 1 siswa.');
        $this->assertSame(['kolaborasi' => 'SB'], $k->nilai()->sole()->capaian);

        $this->actingAs($guruLain->user)->get(route('kokurikuler.show', $k))->assertForbidden();
        $this->actingAs($this->kepsek)->get(route('kokurikuler.show', $k))->assertOk()->assertDontSee('Simpan penilaian');
        $rapor = $this->actingAs($this->admin)->get(route('rapor.show', [$this->siswa, $this->tahun, 1]))->assertOk();
        $rapor->assertSee('LAPORAN KOKURIKULER')->assertSee('Bank sampah')->assertSee('Sangat berkembang')->assertSee('Catatan: Rajin memilah');
        $this->get(route('rapor.show', [$this->siswa, $this->tahun, 2]))->assertDontSee('LAPORAN KOKURIKULER');

        // Setelah rapor terbit, wali kelas tidak bisa mengubah; admin tetap bisa.
        $this->kelas->update(['rapor_terbit_1' => now()]);
        $this->actingAs($this->wali->user)->put(route('kokurikuler.update', $k), [...$kegiatan, 'judul' => 'Ubah'])->assertForbidden();
        $this->actingAs($this->admin)->put(route('kokurikuler.update', $k), [...$kegiatan, 'judul' => 'Bank sampah sekolah'])->assertSessionHasNoErrors();
        $this->assertSame('Bank sampah sekolah', $k->fresh()->judul);
        $this->delete(route('kokurikuler.destroy', $k));
        $this->assertDatabaseCount('kokurikuler_siswa', 0);
    }
}
