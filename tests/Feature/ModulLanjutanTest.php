<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AbsensiGuru;
use App\Models\Guru;
use App\Models\Inventaris;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\LogKeuangan;
use App\Models\Mapel;
use App\Models\Pembayaran;
use App\Models\Pendaftar;
use App\Models\Penerimaan;
use App\Models\Pengajaran;
use App\Models\Pengeluaran;
use App\Models\PindahKas;
use App\Models\Siswa;
use App\Models\Tabungan;
use App\Models\Tagihan;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Support\Kas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModulLanjutanTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private User $admin;

    private User $kepsek;

    private Guru $guruA;

    private Guru $guruB;

    private TahunAjaran $tahun;

    private Mapel $mapel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-10-15 08:00');
        Storage::fake('local');

        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $this->kepsek = User::factory()->create(['role' => Role::Kepsek]);
        $this->guruA = Guru::factory()->for(User::factory()->state(['role' => Role::Guru]))->create();
        $this->guruB = Guru::factory()->create();
        $this->tahun = TahunAjaran::create(['tahun_mulai' => 2026, 'semester_aktif' => 1, 'aktif' => true]);
        $this->mapel = Mapel::create(['kode' => 'MTK', 'nama' => 'Matematika', 'kkm' => 70, 'urutan' => 1]);
    }

    /** Sesi baru per user; middleware auth.session menolak sesi yang berganti pemilik. */
    public function actingAs($user, $guard = null)
    {
        $this->flushSession();

        return parent::actingAs($user, $guard);
    }

    private function pengajaran(string $kelas, Guru $guru): Pengajaran
    {
        return Kelas::create(['tahun_ajaran_id' => $this->tahun->id, 'nama' => $kelas, 'tingkat' => 1, 'wali_guru_id' => $guru->id])
            ->pengajaran()->create(['mapel_id' => $this->mapel->id, 'guru_id' => $guru->id]);
    }

    private function jadwalkan(Pengajaran $p, string $mulai, string $selesai, int $hari = 1)
    {
        return $this->post(route('jadwal.store', $p->kelas_id), ['pengajaran_id' => $p->id, 'hari' => $hari, 'mulai' => $mulai, 'selesai' => $selesai]);
    }

    private function pendaftaran(array $ubah = []): array
    {
        return [...[
            'nama' => 'Anak Baru', 'jenis_kelamin' => 'P', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '2020-05-01',
            'alamat' => 'Jl. Melati 1', 'nama_wali' => 'Wali Baru', 'telepon_wali' => '0812000',
            'agama' => 'Katolik', 'nama_ayah' => 'Ayah Baru', 'nama_ibu' => 'Ibu Baru', 'pekerjaan_ibu' => 'Guru',
        ], ...$ubah];
    }

    public function test_halaman_baru_sesuai_peran(): void
    {
        $siswa = Siswa::factory()->for(User::factory()->state(['role' => Role::Siswa]))->create();
        foreach (['absensi-guru.index', 'absensi-guru.rekap', 'ppdb.index', 'inventaris.index', 'pengeluaran.index', 'kas.index', 'kas.pindah', 'laporan-bos.index', 'log-keuangan.index'] as $rute) {
            $this->actingAs($this->admin)->get(route($rute))->assertOk();
            $this->actingAs($this->kepsek)->get(route($rute))->assertOk();
            $this->actingAs($this->guruA->user)->get(route($rute))->assertForbidden();
            $this->actingAs($siswa->user)->get(route($rute))->assertForbidden();
        }
        foreach ([$this->admin, $this->kepsek, $this->guruA->user, $siswa->user] as $user) {
            $this->actingAs($user)->get(route('jadwal.index'))->assertOk();
        }
        $this->actingAs($this->admin)->get(route('inventaris.create'))->assertOk();

        $this->actingAs($this->kepsek);
        $this->post(route('pengeluaran.store'))->assertForbidden();
        $this->post(route('inventaris.store'))->assertForbidden();
        $this->put(route('absensi-guru.store'))->assertForbidden();
        $this->put(route('ppdb.buka'))->assertForbidden();
        $this->post(route('kas.store'))->assertForbidden();
        $this->post(route('kas.pindah'))->assertForbidden();
    }

    public function test_logo_diganti_dihapus_dan_tampil_di_kop(): void
    {
        $identitas = ['nama' => 'SDN 1', 'kode' => 'SDN1', 'alamat' => 'Jl. A', 'kota' => 'Bandung', 'kepala' => 'Kepala'];
        $logo = fn () => UploadedFile::fake()->createWithContent('logo.png', base64_decode(self::PNG));
        $this->actingAs($this->admin)->get(route('logo'))->assertNotFound();

        $this->put(route('pengaturan.update'), [...$identitas, 'logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg onload="alert(1)"/>')])->assertSessionHasErrors('logo');
        $this->put(route('pengaturan.update'), [...$identitas, 'logo' => $logo()])->assertSessionHasNoErrors();
        $this->get(route('logo'))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('pengaturan.index'))->assertSee(route('logo'));

        $siswa = Siswa::factory()->create();
        $this->pengajaran('1A', $this->guruA)->kelas->siswa()->attach($siswa, ['tahun_ajaran_id' => $this->tahun->id]);
        $this->get(route('rapor.show', [$siswa, $this->tahun, 1]))->assertOk()->assertSee('kop berlogo');

        $this->put(route('pengaturan.update'), [...$identitas, 'logo' => $logo()]);
        $this->assertCount(1, Storage::disk('local')->files('logo'));
        $this->put(route('pengaturan.update'), $identitas); // simpan biasa tidak menghilangkan logo
        $this->get(route('logo'))->assertOk();
        $this->put(route('pengaturan.update'), [...$identitas, 'hapus_logo' => 1]);
        $this->assertCount(0, Storage::disk('local')->files('logo'));
        $this->get(route('logo'))->assertNotFound();
    }

    public function test_jadwal_bentrok_kelas_atau_guru_ditolak(): void
    {
        $a = $this->pengajaran('1A', $this->guruA);
        $b = $this->pengajaran('1B', $this->guruA);
        $c = $this->pengajaran('1C', $this->guruB);
        $this->actingAs($this->admin);

        $this->jadwalkan($a, '07:00', '08:00')->assertSessionHasNoErrors();
        $this->jadwalkan($a, '07:30', '08:30')->assertSessionHasErrors('mulai'); // kelas sama
        $this->jadwalkan($b, '07:59', '09:00')->assertSessionHasErrors('mulai'); // guru sama
        $this->jadwalkan($b, '08:00', '09:00')->assertSessionHasNoErrors(); // bersambung, bukan bentrok
        $this->jadwalkan($b, '07:00', '08:00', 2)->assertSessionHasNoErrors(); // hari lain
        $this->jadwalkan($c, '07:00', '08:00')->assertSessionHasNoErrors(); // kelas dan guru lain
        $this->jadwalkan($a, '10:00', '09:00')->assertSessionHasErrors('selesai');
        $this->assertSame(4, Jadwal::count());

        // Guru pengganti 1C sudah mengajar 1A di jam itu: perubahan dibatalkan seluruhnya.
        $this->put(route('kelas.update', $c->kelas_id), ['nama' => '1C', 'tingkat' => 1, 'wali_guru_id' => $this->guruB->id, 'guru' => [$this->mapel->id => $this->guruA->id]])
            ->assertSessionHasErrors('mulai');
        $this->assertSame($this->guruB->id, $c->fresh()->guru_id);

        $this->actingAs($this->guruA->user)->get(route('jadwal.index'))->assertSee('Kelas 1A')->assertSee('Kelas 1B')->assertDontSee('Kelas 1C');
    }

    public function test_absensi_guru_bisa_dikoreksi_dan_direkap(): void
    {
        $kirim = fn (string $a, string $tanggal = '2026-10-15') => $this->put(route('absensi-guru.store'), ['tanggal' => $tanggal, 'status' => [$this->guruA->id => $a, $this->guruB->id => 'H']]);
        $this->actingAs($this->admin);
        $kirim('S')->assertSessionHasNoErrors();
        $kirim('D')->assertSessionHasNoErrors();
        $kirim('X')->assertSessionHasErrors();
        $kirim('H', '2026-10-16')->assertSessionHasErrors('tanggal');

        $this->assertSame(2, AbsensiGuru::count());
        $this->assertSame('D', AbsensiGuru::where('guru_id', $this->guruA->id)->value('status'));
        $this->get(route('absensi-guru.rekap', ['bulan' => '2026-10']))->assertOk()->assertViewHas('guru', fn ($g) => $g->sum(fn ($x) => $x->absensi->count()) === 2);
        $this->get(route('absensi-guru.rekap', ['ekspor' => 1]))->assertOk()->assertDownload();
    }

    public function test_ppdb_dari_pendaftaran_sampai_menjadi_siswa(): void
    {
        $this->get(route('ppdb.daftar'))->assertOk()->assertSee('sedang ditutup');
        $this->post(route('ppdb.daftar'), $this->pendaftaran())->assertForbidden();

        $this->actingAs($this->admin)->put(route('ppdb.buka'), ['tahun_dibuka' => $this->tahun->id]);
        auth()->forgetGuards();
        $this->flushSession();

        // Kolom yang bukan hak pendaftar diabaikan.
        $this->post(route('ppdb.daftar'), $this->pendaftaran(['status' => 'diterima', 'siswa_id' => 1]))->assertRedirect(route('ppdb.status'));
        $p = Pendaftar::sole();
        $this->assertSame(['baru', null], [$p->status, $p->siswa_id]);
        $this->post(route('ppdb.daftar'), $this->pendaftaran())->assertSessionHasErrors('nama');
        $this->post(route('ppdb.daftar'), $this->pendaftaran(['nama' => 'Lain', 'agama' => 'Lainnya', 'nama_ibu' => '']))->assertSessionHasErrors(['agama', 'nama_ibu']);
        $this->post(route('ppdb.status'), ['nomor' => $p->nomor, 'tanggal_lahir' => '2020-05-02'])->assertSessionHasErrors('nomor');
        $this->post(route('ppdb.status'), ['nomor' => $p->nomor, 'tanggal_lahir' => '2020-05-01'])->assertOk()->assertSee('Menunggu keputusan');

        $this->actingAs($this->admin);
        $this->get(route('ppdb.index'))->assertOk()->assertSee('Anak Baru');
        $this->post(route('ppdb.daftar-ulang', $p), ['nis' => '27001'])->assertNotFound(); // belum diterima
        $this->put(route('ppdb.update', $p), ['status' => 'diterima']);
        $this->post(route('ppdb.daftar-ulang', $p), ['nis' => $this->admin->username])->assertSessionHasErrors('nis');
        $this->post(route('ppdb.daftar-ulang', $p), ['nis' => '27001'])->assertSessionHasNoErrors();
        $this->post(route('ppdb.daftar-ulang', $p), ['nis' => '27002'])->assertNotFound(); // tidak dua kali

        $this->assertSame(['Anak Baru', 'Katolik', 'Ayah Baru', null, 'Ibu Baru', 'Guru'], array_values(Siswa::sole()->only('nama', 'agama', 'nama_ayah', 'pekerjaan_ayah', 'nama_ibu', 'pekerjaan_ibu')));
        $this->assertSame(Siswa::sole()->id, $p->fresh()->siswa_id);
        $this->delete(route('ppdb.destroy', $p));
        $this->assertModelExists($p);
        $this->get(route('ppdb.index', ['ekspor' => 1]))->assertOk()->assertDownload();
    }

    public function test_formulir_ppdb_umum_dibatasi_lajunya(): void
    {
        foreach (range(1, 10) as $_) {
            $this->post(route('ppdb.status'), ['nomor' => '1', 'tanggal_lahir' => '2020-01-01'])->assertRedirect();
        }
        $this->post(route('ppdb.status'), ['nomor' => '1', 'tanggal_lahir' => '2020-01-01'])->assertTooManyRequests();
    }

    public function test_inventaris_bisa_dikelola(): void
    {
        $barang = ['kode' => 'MJ-01', 'nama' => 'Meja', 'lokasi' => 'Kelas 1A', 'baik' => 20, 'rusak_ringan' => 0, 'rusak_berat' => 0];
        $this->actingAs($this->admin)->post(route('inventaris.store'), $barang)->assertSessionHasNoErrors();
        $this->post(route('inventaris.store'), $barang)->assertSessionHasErrors('kode');
        $meja = Inventaris::sole();
        $this->get(route('inventaris.edit', $meja))->assertOk()->assertSee('MJ-01');
        $this->get(route('inventaris.index', ['kondisi' => 'rusak']))->assertDontSee('MJ-01');
        $this->put(route('inventaris.update', $meja), [...$barang, 'baik' => 18, 'rusak_berat' => 2])->assertSessionHasNoErrors();
        $this->get(route('inventaris.index', ['kondisi' => 'rusak']))->assertSee('MJ-01');
        $this->get(route('inventaris.index', ['ekspor' => 1]))->assertOk()->assertDownload();
        $this->delete(route('inventaris.destroy', $meja));
        $this->assertModelMissing($meja);
    }

    public function test_pengeluaran_dibatalkan_tidak_ikut_total(): void
    {
        $kirim = fn (int $jumlah) => $this->post(route('pengeluaran.store'), ['tanggal' => '2026-10-10', 'kategori' => 'ATK', 'sumber_dana' => 'BOS', 'komponen_bos' => 'Administrasi kegiatan sekolah', 'metode' => 'tunai', 'uraian' => "Kertas {$jumlah}", 'jumlah' => $jumlah]);
        $this->actingAs($this->admin);
        Penerimaan::create(['tanggal' => '2026-10-01', 'sumber_dana' => 'BOS', 'metode' => 'tunai', 'uraian' => 'Saldo awal', 'jumlah' => 120000, 'dicatat_oleh' => $this->admin->id]);
        $kirim(50000)->assertSessionHasNoErrors();
        $kirim(70000)->assertSessionHasNoErrors();
        $kirim(0)->assertSessionHasErrors('jumlah');

        $batal = Pengeluaran::where('jumlah', 70000)->sole();
        $this->put(route('pengeluaran.batal', $batal))->assertSessionHasErrors('alasan_batal');
        $this->put(route('pengeluaran.batal', $batal), ['alasan_batal' => 'Salah input'])->assertSessionHas('sukses');
        $this->put(route('pengeluaran.batal', $batal), ['alasan_batal' => 'Lagi'])->assertSessionHas('gagal');

        $this->get(route('pengeluaran.index'))->assertViewHas('perKategori', fn ($k) => (int) $k->sum() === 50000)->assertSee('Salah input');
        $this->get(route('dashboard'))->assertViewHas('pengeluaran', fn ($n) => (int) $n === 50000);
        $this->get(route('pengeluaran.index', ['ekspor' => 1]))->assertOk()->assertDownload();
    }

    public function test_berkas_ppdb_privat_divalidasi_dan_ikut_terhapus(): void
    {
        $disk = Storage::disk('local');
        $this->actingAs($this->admin)->put(route('ppdb.buka'), ['tahun_dibuka' => $this->tahun->id]);
        auth()->forgetGuards();
        $this->flushSession();
        // Bukan berkas fake(): yang diuji adalah isi berkas, bukan namanya.
        file_put_contents($path = tempnam(sys_get_temp_dir(), 'uji'), '<?php echo 1;');
        $palsu = new UploadedFile($path, 'akta.jpg', 'image/jpeg', null, true);
        $foto = fn () => UploadedFile::fake()->createWithContent('akta.png', base64_decode(self::PNG));

        $this->post(route('ppdb.daftar'), $this->pendaftaran(['akta' => $palsu]))->assertSessionHasErrors('akta');
        $this->post(route('ppdb.daftar'), $this->pendaftaran(['kk' => UploadedFile::fake()->create('kk.pdf', 5121, 'application/pdf')]))->assertSessionHasErrors('kk');
        $this->post(route('ppdb.daftar'), $this->pendaftaran(['akta' => '../../.env']))->assertSessionHasErrors('akta');
        $this->assertSame([], $disk->files('ppdb'));

        $this->post(route('ppdb.daftar'), $this->pendaftaran(['akta' => $foto()]))->assertSessionHasNoErrors();
        $p = Pendaftar::sole();
        $this->assertNull($p->kk);
        $disk->assertExists($p->akta);
        $this->post(route('ppdb.daftar'), $this->pendaftaran(['akta' => $foto()]))->assertSessionHasErrors('nama');
        $this->assertCount(1, $disk->files('ppdb'));

        $this->get(route('ppdb.berkas', [$p, 'akta']))->assertRedirect(route('login'));
        $this->actingAs($this->guruA->user)->get(route('ppdb.berkas', [$p, 'akta']))->assertForbidden();
        $this->actingAs($this->kepsek)->get(route('ppdb.berkas', [$p, 'akta']))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('ppdb.berkas', [$p, 'kk']))->assertNotFound();
        $this->get(route('ppdb.berkas', [$p, 'alamat']))->assertNotFound();
        $this->get(route('ppdb.index'))->assertSee(route('ppdb.berkas', [$p, 'akta']));

        $this->actingAs($this->admin)->delete(route('ppdb.destroy', $p));
        $this->assertSame([], $disk->files('ppdb'));
    }

    public function test_saldo_kas_per_sumber_dana_tanpa_transaksi_batal(): void
    {
        $oleh = ['dicatat_oleh' => $this->admin->id];
        $batal = ['dibatalkan_at' => now(), 'dibatalkan_oleh' => $this->admin->id, 'alasan_batal' => 'x'];
        $tagihan = Tagihan::create(['siswa_id' => Siswa::factory()->create()->id, 'jenis' => 'SPP', 'periode' => '2026-10', 'nominal' => 900000, 'jatuh_tempo' => '2026-10-10']);
        foreach ([['2026-09-30', 100000, []], ['2026-10-05', 200000, []], ['2026-10-05', 50000, []], ['2026-10-06', 70000, $batal]] as [$tanggal, $jumlah, $lain]) {
            Pembayaran::create(['tagihan_id' => $tagihan->id, 'tanggal' => $tanggal, 'jumlah' => $jumlah, 'metode' => 'tunai', ...$oleh, ...$lain]);
        }
        foreach ([['SPP/Komite', 30000, []], ['BOS', 400000, []], ['BOS', 99000, $batal]] as [$sumber, $jumlah, $lain]) {
            Pengeluaran::create(['tanggal' => '2026-10-07', 'kategori' => 'ATK', 'sumber_dana' => $sumber, 'metode' => 'tunai', 'uraian' => 'Kertas', 'jumlah' => $jumlah, ...$oleh, ...$lain]);
        }

        $this->actingAs($this->admin);
        $terima = ['tanggal' => '2026-09-01', 'sumber_dana' => 'BOS', 'metode' => 'transfer', 'uraian' => 'Saldo awal', 'jumlah' => 1000000];
        $this->post(route('kas.store'), $terima)->assertSessionHasNoErrors();
        $this->post(route('kas.store'), [...$terima, 'tanggal' => '2026-10-16'])->assertSessionHasErrors('tanggal');
        $this->post(route('kas.store'), [...$terima, 'tanggal' => '2026-10-02', 'uraian' => 'Salah ketik'])->assertSessionHasNoErrors();
        $salah = Penerimaan::where('uraian', 'Salah ketik')->sole();
        $this->put(route('kas.batal', $salah))->assertSessionHasErrors('alasan_batal');
        $this->put(route('kas.batal', $salah), ['alasan_batal' => 'Dobel'])->assertSessionHas('sukses');
        $this->put(route('kas.batal', $salah), ['alasan_batal' => 'Lagi'])->assertSessionHas('gagal');

        $this->assertSame([
            'BOS' => ['awal' => 1000000, 'masuk' => 0, 'keluar' => 400000, 'pindah' => 0, 'tunai' => -400000, 'transfer' => 1000000, 'akhir' => 600000],
            'SPP/Komite' => ['awal' => 100000, 'masuk' => 250000, 'keluar' => 30000, 'pindah' => 0, 'tunai' => 320000, 'transfer' => 0, 'akhir' => 320000],
            'Lainnya' => ['awal' => 0, 'masuk' => 0, 'keluar' => 0, 'pindah' => 0, 'tunai' => 0, 'transfer' => 0, 'akhir' => 0],
        ], Kas::ringkasan('2026-10-01', '2026-10-31')->all());

        // Saldo berjalan di baris terakhir harus sama dengan saldo akhir.
        $this->get(route('kas.index'))->assertOk()->assertSee('Pembayaran siswa (2 transaksi)')->assertSee('Dobel')
            ->assertViewHas('mutasi', fn ($m) => $m->count() === 3 && $m->last()->saldo === 920000);
        $this->get(route('kas.index', ['sumber' => 'BOS']))->assertViewHas('mutasi', fn ($m) => $m->count() === 1 && $m->last()->saldo === 600000);
        $this->get(route('dashboard'))->assertViewHas('kas', ['tunai' => -80000, 'bos' => 1000000, 'komite' => 0]);
        $this->get(route('kas.index', ['ekspor' => 1]))->assertOk()->assertDownload();
    }

    public function test_setor_dan_tarik_memindahkan_saldo_tanpa_mengubah_total(): void
    {
        $this->actingAs($this->admin);
        $dasar = ['tanggal' => '2026-10-02', 'sumber_dana' => 'BOS'];
        $this->post(route('kas.store'), [...$dasar, 'uraian' => 'Saldo awal', 'jumlah' => 1000000])->assertSessionHasErrors('metode');
        $this->post(route('kas.store'), [...$dasar, 'uraian' => 'Saldo awal', 'jumlah' => 1000000, 'metode' => 'tunai'])->assertSessionHasNoErrors();
        $tagihan = Tagihan::create(['siswa_id' => Siswa::factory()->create()->id, 'jenis' => 'SPP', 'periode' => '2026-10', 'nominal' => 900000, 'jatuh_tempo' => '2026-10-10']);
        foreach (['tunai' => 10000, 'transfer' => 20000] as $metode => $jumlah) {
            Pembayaran::create(['tagihan_id' => $tagihan->id, 'tanggal' => '2026-10-04', 'jumlah' => $jumlah, 'metode' => $metode, 'dicatat_oleh' => $this->admin->id]);
        }

        $pindah = fn (string $arah, int $jumlah, string $tanggal) => $this->post(route('kas.pindah'), [...$dasar, 'arah' => $arah, 'jumlah' => $jumlah, 'tanggal' => $tanggal]);
        $pindah('setor', 700000, '2026-10-05')->assertSessionHasNoErrors();
        $pindah('tarik', 50000, '2026-10-06')->assertSessionHasNoErrors();
        $pindah('setor', 5000, '2026-10-07')->assertSessionHasNoErrors();
        $pindah('kirim', 1, '2026-10-07')->assertSessionHasErrors('arah');
        $pindah('setor', 1, '2026-10-16')->assertSessionHasErrors('tanggal');
        $salah = PindahKas::where('jumlah', 5000)->sole();
        $this->put(route('kas.pindah.batal', $salah), ['alasan_batal' => 'Dobel'])->assertSessionHas('sukses');
        $this->put(route('kas.pindah.batal', $salah), ['alasan_batal' => 'Lagi'])->assertSessionHas('gagal');
        $this->get(route('kas.pindah'))->assertOk()->assertSee('Dibatalkan: Dobel');

        $ringkasan = Kas::ringkasan('2026-10-01', '2026-10-31');
        $this->assertSame(['awal' => 0, 'masuk' => 1000000, 'keluar' => 0, 'pindah' => 0, 'tunai' => 350000, 'transfer' => 650000, 'akhir' => 1000000], $ringkasan['BOS']);
        $this->assertSame([10000, 20000], [$ringkasan['SPP/Komite']['tunai'], $ringkasan['SPP/Komite']['transfer']]);

        // Gabungan menyembunyikan setor/tarik; per tempat menampilkannya, dan saldonya sama dengan ringkasan.
        $saldo = fn (array $filter, int $jumlah, int $akhir) => $this->get(route('kas.index', $filter))->assertOk()
            ->assertViewHas('mutasi', fn ($m) => $m->count() === $jumlah && $m->last()->saldo === $akhir);
        $saldo([], 3, 1030000);
        $saldo(['tempat' => 'tunai'], 4, 360000);
        $saldo(['tempat' => 'bos'], 2, 650000);
        $saldo(['tempat' => 'komite'], 1, 20000);
        // Dana lain di bank ikut rekening komite, tidak pernah ke rekening BOS.
        $this->post(route('kas.store'), [...$dasar, 'sumber_dana' => 'Lainnya', 'uraian' => 'Hibah', 'jumlah' => 3000, 'metode' => 'transfer'])->assertSessionHasNoErrors();
        $saldo(['tempat' => 'bos'], 2, 650000);
        $saldo(['tempat' => 'komite'], 2, 23000);
        $this->get(route('kas.index'))->assertViewHas('perTempat', ['tunai' => 360000, 'bos' => 650000, 'komite' => 23000]);
        $this->get(route('kas.index', ['tempat' => 'tunai', 'ekspor' => 1]))->assertOk()->assertDownload();

        // Bulan berikutnya dibuka dengan saldo yang sudah dipindah.
        $this->travelTo('2026-11-03 08:00');
        $this->get(route('kas.index', ['tempat' => 'tunai']))->assertViewHas('saldoAwal', 360000);
        $this->get(route('kas.index'))->assertViewHas('saldoAwal', 1033000);
    }

    public function test_perubahan_yang_membuat_saldo_minus_ditolak(): void
    {
        $this->actingAs($this->admin);
        $terima = fn (string $tanggal, string $metode, int $jumlah) => $this->post(route('kas.store'), ['tanggal' => $tanggal, 'sumber_dana' => 'SPP/Komite', 'metode' => $metode, 'uraian' => "Terima {$jumlah}", 'jumlah' => $jumlah])->assertSessionHasNoErrors();
        $belanja = fn (string $tanggal, int $jumlah, array $ubah = []) => $this->post(route('pengeluaran.store'), [...['tanggal' => $tanggal, 'kategori' => 'ATK', 'sumber_dana' => 'SPP/Komite', 'metode' => 'tunai', 'uraian' => 'Kertas', 'jumlah' => $jumlah], ...$ubah]);
        $pindah = fn (array $data) => $this->post(route('kas.pindah'), ['tanggal' => '2026-10-10', 'sumber_dana' => 'SPP/Komite', ...$data]);
        $batal = fn (string $rute, $catatan) => $this->put(route($rute, $catatan), ['alasan_batal' => 'Salah']);

        $terima('2026-10-02', 'tunai', 100);
        $belanja('2026-10-01', 10)->assertSessionHasErrors('saldo'); // uangnya belum ada pada tanggal itu
        $belanja('2026-10-05', 101)->assertSessionHasErrors(['saldo' => 'Saldo tidak cukup: dana SPP/Komite di Kas tunai akan minus Rp 1 pada 5 Oktober 2026.']);
        $belanja('2026-10-05', 10, ['metode' => 'transfer'])->assertSessionHasErrors('saldo'); // tempat lain tidak ikut dihitung
        $belanja('2026-10-05', 10, ['sumber_dana' => 'BOS', 'komponen_bos' => 'Pembayaran honor'])->assertSessionHasErrors('saldo');
        $belanja('2026-10-05', 100)->assertSessionHasNoErrors(); // tepat habis
        $belanja('2026-10-03', 1)->assertSessionHasErrors('saldo'); // bertanggal mundur, saldo tanggal 5 ikut minus
        $this->assertSame(1, Pengeluaran::count());

        $batal('kas.batal', Penerimaan::sole())->assertSessionHasErrors('saldo');
        $this->assertNull(Penerimaan::sole()->dibatalkan_at);

        // Pembayaran siswa yang uangnya sudah dipakai tidak bisa dibatalkan sebelum pemakaiannya dibatalkan.
        $tagihan = Tagihan::create(['siswa_id' => Siswa::factory()->create()->id, 'jenis' => 'SPP', 'periode' => '2026-10', 'nominal' => 50, 'jatuh_tempo' => '2026-10-10']);
        $bayar = Pembayaran::create(['tagihan_id' => $tagihan->id, 'tanggal' => '2026-10-09', 'jumlah' => 50, 'metode' => 'tunai', 'dicatat_oleh' => $this->admin->id]);
        $pindah(['arah' => 'setor', 'jumlah' => 51])->assertSessionHasErrors('saldo');
        $pindah(['arah' => 'setor', 'jumlah' => 50])->assertSessionHasNoErrors();
        $batal('pembayaran.batal', $bayar)->assertSessionHasErrors('saldo');

        $pindah(['arah' => 'antar', 'ke_sumber_dana' => 'BOS', 'jumlah' => 51])->assertSessionHasErrors('saldo');
        $pindah(['arah' => 'antar', 'ke_sumber_dana' => 'BOS', 'jumlah' => 50])->assertSessionHasNoErrors();
        $pindah(['arah' => 'tarik', 'jumlah' => 1])->assertSessionHasErrors('saldo');
        $batal('kas.pindah.batal', PindahKas::where('arah', 'setor')->sole())->assertSessionHasErrors('saldo');
        $belanja('2026-10-11', 50, ['sumber_dana' => 'BOS', 'komponen_bos' => 'Pembayaran honor', 'metode' => 'transfer'])->assertSessionHasNoErrors();
        $batal('kas.pindah.batal', PindahKas::where('arah', 'antar')->sole())->assertSessionHasErrors('saldo');

        // Dibatalkan dari yang terakhir, semuanya boleh.
        $batal('pengeluaran.batal', Pengeluaran::where('sumber_dana', 'BOS')->sole())->assertSessionHas('sukses');
        $batal('kas.pindah.batal', PindahKas::where('arah', 'antar')->sole())->assertSessionHas('sukses');
        $batal('kas.pindah.batal', PindahKas::where('arah', 'setor')->sole())->assertSessionHas('sukses');
        $batal('pembayaran.batal', $bayar)->assertSessionHas('sukses');
    }

    public function test_pindah_antar_rekening_menggeser_sumber_dana_bukan_total(): void
    {
        $this->actingAs($this->admin);
        $terima = fn (string $sumber, int $jumlah) => $this->post(route('kas.store'), ['tanggal' => '2026-10-01', 'sumber_dana' => $sumber, 'metode' => 'transfer', 'uraian' => 'Saldo awal', 'jumlah' => $jumlah])->assertSessionHasNoErrors();
        $terima('BOS', 1000);
        $terima('SPP/Komite', 500);
        $pindah = fn (array $ubah = []) => $this->post(route('kas.pindah'), [...['tanggal' => '2026-10-02', 'arah' => 'antar', 'sumber_dana' => 'SPP/Komite', 'ke_sumber_dana' => 'BOS', 'jumlah' => 200], ...$ubah]);
        $pindah()->assertSessionHasNoErrors();
        $pindah(['ke_sumber_dana' => ''])->assertSessionHasErrors('ke_sumber_dana');
        $pindah(['ke_sumber_dana' => 'SPP/Komite'])->assertSessionHasErrors('ke_sumber_dana');
        $pindah(['ke_sumber_dana' => 'Lainnya'])->assertSessionHasErrors('ke_sumber_dana'); // rekeningnya sama
        $pindah(['jumlah' => 50])->assertSessionHasNoErrors();
        $this->put(route('kas.pindah.batal', PindahKas::where('jumlah', 50)->sole()), ['alasan_batal' => 'Dobel'])->assertSessionHas('sukses');
        $pindah(['arah' => 'tarik', 'jumlah' => 30])->assertSessionHasNoErrors(); // tujuan yang tersisa di formulir diabaikan
        $this->assertNull(PindahKas::where('arah', 'tarik')->sole()->ke_sumber_dana);
        $this->get(route('kas.pindah'))->assertOk()->assertSee('Rekening Komite ke Rekening BOS');

        $r = Kas::ringkasan('2026-10-01', '2026-10-31');
        $this->assertSame(['awal' => 0, 'masuk' => 1000, 'keluar' => 0, 'pindah' => 200, 'tunai' => 0, 'transfer' => 1200, 'akhir' => 1200], $r['BOS']);
        $this->assertSame(['awal' => 0, 'masuk' => 500, 'keluar' => 0, 'pindah' => -200, 'tunai' => 30, 'transfer' => 270, 'akhir' => 300], $r['SPP/Komite']);

        // Untuk setiap saringan, saldo berjalan terakhir harus sama dengan ringkasannya.
        $saldo = fn (array $filter, int $jumlah, int $akhir) => $this->get(route('kas.index', $filter))->assertOk()
            ->assertViewHas('mutasi', fn ($m) => $m->count() === $jumlah && $m->last()->saldo === $akhir);
        $saldo([], 2, 1500);
        $saldo(['sumber' => 'BOS'], 2, 1200);
        $saldo(['sumber' => 'SPP/Komite'], 2, 300);
        $saldo(['tempat' => 'bos'], 2, 1200);
        $saldo(['tempat' => 'komite'], 3, 270);
        $saldo(['tempat' => 'tunai'], 1, 30);

        $this->travelTo('2026-11-03 08:00');
        $this->assertSame([1200, 0, 1200], array_values(array_intersect_key(Kas::ringkasan('2026-11-01', '2026-11-30')['BOS'], array_flip(['awal', 'pindah', 'akhir']))));
        $this->get(route('kas.index', ['sumber' => 'SPP/Komite']))->assertViewHas('saldoAwal', 300);
        $this->get(route('kas.index'))->assertViewHas('saldoAwal', 1500)->assertDontSee('Pindah</th>', false);
    }

    public function test_laporan_bos_per_komponen(): void
    {
        $this->actingAs($this->admin);
        foreach (['BOS' => 'transfer', 'SPP/Komite' => 'tunai'] as $sumber => $metode) {
            Penerimaan::create(['tanggal' => '2026-10-01', 'sumber_dana' => $sumber, 'metode' => $metode, 'uraian' => 'Pencairan', 'jumlah' => 1000000, 'dicatat_oleh' => $this->admin->id]);
        }
        $belanja = fn (array $ubah) => $this->post(route('pengeluaran.store'), [...['tanggal' => '2026-10-10', 'kategori' => 'Honor', 'sumber_dana' => 'BOS', 'metode' => 'transfer', 'uraian' => 'Honor', 'jumlah' => 300000], ...$ubah]);
        $belanja([])->assertSessionHasErrors('komponen_bos');
        $belanja(['komponen_bos' => 'Bukan komponen'])->assertSessionHasErrors('komponen_bos');
        $belanja(['komponen_bos' => 'Pembayaran honor'])->assertSessionHasNoErrors();
        $belanja(['sumber_dana' => 'SPP/Komite', 'metode' => 'tunai', 'komponen_bos' => 'Pembayaran honor', 'jumlah' => 50000])->assertSessionHasNoErrors();
        $this->assertNull(Pengeluaran::where('sumber_dana', 'SPP/Komite')->sole()->komponen_bos);
        // Tercatat sebelum ada komponen.
        $lama = Pengeluaran::create(['tanggal' => '2026-10-05', 'kategori' => 'ATK', 'sumber_dana' => 'BOS', 'metode' => 'transfer', 'uraian' => 'Kertas', 'jumlah' => 200000, 'dicatat_oleh' => $this->admin->id]);

        $this->get(route('laporan-bos.index'))->assertOk()->assertSee('Belum ada komponen')
            ->assertViewHas('saldo', fn ($s) => $s['masuk'] === 1000000 && $s['keluar'] === 500000 && $s['akhir'] === 500000)
            ->assertViewHas('perKomponen', fn ($k) => $k['Pembayaran honor']['jumlah'] === 300000 && $k['']['jumlah'] === 200000 && $k['Asesmen dan evaluasi pembelajaran']['n'] === 0)
            ->assertViewHas('tanpaKomponen', fn ($t) => $t->modelKeys() === [$lama->id]);

        $this->put(route('pengeluaran.komponen', $lama), ['komponen_bos' => 'Salah'])->assertSessionHasErrors('komponen_bos');
        $this->put(route('pengeluaran.komponen', $lama), ['komponen_bos' => 'Administrasi kegiatan sekolah'])->assertSessionHas('sukses');
        $this->put(route('pengeluaran.komponen', Pengeluaran::where('sumber_dana', 'SPP/Komite')->sole()), ['komponen_bos' => 'Pembayaran honor'])->assertNotFound();
        $this->assertSame('Kertas (05/10/2026): belum ada menjadi Administrasi kegiatan sekolah', LogKeuangan::sole()->uraian);
        $this->get(route('laporan-bos.index'))->assertViewHas('perKomponen', fn ($k) => ! $k->has('') && $k['Administrasi kegiatan sekolah']['jumlah'] === 200000);
        $this->get(route('laporan-bos.index', ['dari' => '2026-10-06']))->assertViewHas('saldo', fn ($s) => $s['awal'] === 800000 && $s['keluar'] === 300000);
        $this->get(route('laporan-bos.index', ['ekspor' => 1]))->assertOk()->assertDownload();
        $this->actingAs($this->kepsek)->put(route('pengeluaran.komponen', $lama), ['komponen_bos' => 'Pembayaran honor'])->assertForbidden();
    }

    public function test_tabungan_siswa_tidak_pernah_minus(): void
    {
        $siswa = Siswa::factory()->for(User::factory()->state(['role' => Role::Siswa]))->create(['status' => 'aktif']);
        $lulus = Siswa::factory()->create(['status' => 'aktif']);
        $kosong = Siswa::factory()->create(['status' => 'lulus']);
        $catat = fn (Siswa $s, string $jenis, int $jumlah, string $tanggal = '2026-10-10') => $this->post(route('tabungan.store', $s), ['tanggal' => $tanggal, 'jenis' => $jenis, 'jumlah' => $jumlah]);

        foreach (['tabungan.index' => [], 'tabungan.show' => [$siswa]] as $rute => $param) {
            $this->actingAs($this->guruA->user)->get(route($rute, $param))->assertForbidden();
            $this->actingAs($this->kepsek)->get(route($rute, $param))->assertOk();
        }
        $this->post(route('tabungan.store', $siswa), [])->assertForbidden();

        $this->actingAs($this->admin);
        $catat($siswa, 'setor', 100000)->assertSessionHasNoErrors();
        $catat($siswa, 'tarik', 30000, '2026-10-12')->assertSessionHasNoErrors();
        $catat($siswa, 'tarik', 70001, '2026-10-13')->assertSessionHasErrors(['saldo' => 'Saldo tabungan tidak cukup: akan minus Rp 1 pada 13 Oktober 2026.']);
        $catat($siswa, 'tarik', 1, '2026-10-09')->assertSessionHasErrors('saldo'); // uangnya belum ada pada tanggal itu
        $catat($siswa, 'tarik', 1, '2026-10-16')->assertSessionHasErrors('tanggal');
        $setor = Tabungan::where('jenis', 'setor')->sole();
        $this->put(route('tabungan.batal', $setor), ['alasan_batal' => 'Salah siswa'])->assertSessionHasErrors('saldo'); // penarikannya masih ada
        $this->put(route('tabungan.batal', Tabungan::where('jenis', 'tarik')->sole()), ['alasan_batal' => 'Dobel'])->assertSessionHas('sukses');
        $this->assertSame(100000, Tabungan::saldo($siswa->id));
        $this->get(route('tabungan.show', $siswa))->assertOk()->assertSee('Dibatalkan: Dobel')->assertViewHas('saldo', 100000);

        $catat($lulus, 'setor', 25000)->assertSessionHasNoErrors();
        $lulus->update(['status' => 'lulus']);
        $catat($lulus, 'setor', 1000)->assertSessionHasErrors('jenis');
        $this->get(route('tabungan.index'))->assertOk()->assertViewHas('total', 125000)
            ->assertViewHas('siswa', fn ($d) => $d->pluck('id')->sort()->values()->all() === collect([$siswa->id, $lulus->id])->sort()->values()->all())
            ->assertDontSee($kosong->nama);
        $catat($lulus, 'tarik', 25000)->assertSessionHasNoErrors();
        $this->get(route('tabungan.index'))->assertViewHas('siswa', fn ($d) => $d->modelKeys() === [$siswa->id]);
        $this->get(route('tabungan.index', ['ekspor' => 1]))->assertOk()->assertDownload();
        $this->get(route('log-keuangan.index'))->assertSee('Tabungan dibatalkan')->assertSee('Setor tabungan '.$siswa->nama);

        $this->actingAs($siswa->user)->get(route('dashboard'))->assertOk()->assertSee('Tabungan: Rp 100.000');
        $this->get(route('tabungan.show', $siswa))->assertForbidden();
    }

    public function test_setoran_tabungan_sekelas(): void
    {
        $kelas = $this->pengajaran('1A', $this->guruA)->kelas;
        [$a, $b, $keluar] = Siswa::factory()->count(3)->create(['status' => 'aktif'])->all();
        $kelas->siswa()->attach([$a->id, $b->id, $keluar->id], ['tahun_ajaran_id' => $this->tahun->id]);
        $keluar->update(['status' => 'pindah']);
        $luar = Siswa::factory()->create(['status' => 'aktif']);
        $kirim = fn (array $jumlah, string $tanggal = '2026-10-12') => $this->post(route('tabungan.kelas', $kelas), ['tanggal' => $tanggal, 'keterangan' => 'Mingguan', 'jumlah' => $jumlah]);

        $this->actingAs($this->kepsek)->get(route('tabungan.kelas', $kelas))->assertForbidden();
        $this->actingAs($this->admin)->get(route('tabungan.index', ['kelas_id' => $kelas->id]))->assertSee('Setoran sekelas 1A');
        $this->get(route('tabungan.kelas', $kelas))->assertOk()->assertSee($a->nama)->assertDontSee($keluar->nama);
        $kirim([$a->id => null, $b->id => null])->assertSessionHasErrors('jumlah');
        $kirim([$a->id => 0])->assertSessionHasErrors('jumlah.'.$a->id);
        $kirim([$a->id => 5000], '2026-10-16')->assertSessionHasErrors('tanggal');
        $kirim([$a->id => 5000, $b->id => null, $keluar->id => 1000, $luar->id => 9000])->assertSessionHas('sukses', '1 setoran kelas 1A tercatat, total Rp 5.000.');
        $this->assertSame([5000, 0, 0, 0], [Tabungan::saldo($a->id), Tabungan::saldo($b->id), Tabungan::saldo($keluar->id), Tabungan::saldo($luar->id)]);
        $this->assertSame('Mingguan', Tabungan::sole()->keterangan);
        $this->get(route('tabungan.kelas', [$kelas, 'tanggal' => '2026-10-12']))->assertSee('Sudah ada 1 setoran');

        $lama = Kelas::create(['tahun_ajaran_id' => TahunAjaran::create(['tahun_mulai' => 2025, 'semester_aktif' => 2, 'aktif' => false])->id, 'nama' => '1B', 'tingkat' => 1]);
        $this->get(route('tabungan.kelas', $lama))->assertNotFound();
    }
}
