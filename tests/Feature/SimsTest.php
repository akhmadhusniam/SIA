<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Absensi;
use App\Models\CatatanRapor;
use App\Models\CatatanSiswa;
use App\Models\Guru;
use App\Models\HariLibur;
use App\Models\Izin;
use App\Models\Jadwal;
use App\Models\JurnalMengajar;
use App\Models\Kelas;
use App\Models\LogKeuangan;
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
use App\Support\WhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SimsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kepsek;

    private Guru $wali;

    private Guru $guruLain;

    private TahunAjaran $tahun;

    private Mapel $mapel;

    private Kelas $kelas;

    private Siswa $siswa;

    private Siswa $siswaLain;

    private Pengajaran $pengajaran;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-10-15 08:00');

        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $this->kepsek = User::factory()->create(['role' => Role::Kepsek]);
        $this->wali = Guru::factory()->for(User::factory()->state(['role' => Role::Guru]))->create();
        $this->guruLain = Guru::factory()->for(User::factory()->state(['role' => Role::Guru]))->create();
        $this->tahun = TahunAjaran::create(['tahun_mulai' => 2026, 'semester_aktif' => 1, 'aktif' => true]);
        $this->mapel = Mapel::create(['kode' => 'MTK', 'nama' => 'Matematika', 'kkm' => 70, 'urutan' => 1]);
        $this->kelas = $this->buatKelas('1A', $this->wali);
        $this->siswa = Siswa::factory()->for(User::factory()->state(['role' => Role::Siswa]))->create();
        $this->siswaLain = Siswa::factory()->for(User::factory()->state(['role' => Role::Siswa]))->create();
        $this->kelas->siswa()->attach($this->siswa, ['tahun_ajaran_id' => $this->tahun->id]);
        $this->pengajaran = $this->kelas->pengajaran()->create(['mapel_id' => $this->mapel->id, 'guru_id' => $this->wali->id]);
    }

    /** Sesi baru per user; middleware auth.session menolak sesi yang berganti pemilik. */
    public function actingAs($user, $guard = null)
    {
        $this->flushSession();

        return parent::actingAs($user, $guard);
    }

    private function buatKelas(string $nama, Guru $wali): Kelas
    {
        return Kelas::create(['tahun_ajaran_id' => $this->tahun->id, 'nama' => $nama, 'tingkat' => 1, 'wali_guru_id' => $wali->id]);
    }

    private function buatTagihan(int $nominal = 100000): Tagihan
    {
        return Tagihan::create(['siswa_id' => $this->siswa->id, 'jenis' => 'SPP', 'periode' => '2026-09', 'nominal' => $nominal, 'jatuh_tempo' => '2026-09-10']);
    }

    private function bayar(Tagihan $tagihan, int $jumlah)
    {
        return $this->actingAs($this->admin)->post(route('pembayaran.store', $tagihan), ['tanggal' => '2026-10-15', 'jumlah' => $jumlah, 'metode' => 'tunai']);
    }

    public function test_semua_halaman_terbuka_untuk_role_yang_berhak_dan_tertutup_untuk_yang_lain(): void
    {
        $tagihan = $this->buatTagihan();
        $this->bayar($tagihan, 40000);
        $bayar = Pembayaran::first();
        $this->actingAs($this->admin)->post(route('surat.keterangan', $this->siswa), ['keperluan' => 'beasiswa']);
        $surat = Surat::first();
        $this->kelas->update(['rapor_terbit_1' => now()]); // siswa hanya melihat rapor yang sudah terbit
        $rapor = [$this->siswa, $this->tahun, 1];
        $pengumuman = Pengumuman::create(['judul' => 'Libur', 'isi' => 'Sekolah libur.']);

        $halaman = [
            'admin' => [
                route('siswa.create'), route('kelas.kartu', $this->kelas), route('siswa.edit', $this->siswa), route('guru.create'), route('guru.edit', $this->wali),
                route('mapel.index'), route('mapel.edit', $this->mapel), route('tahun-ajaran.index'), route('akun.index'),
                route('surat.create', ['arah' => 'masuk']), route('surat.create', ['arah' => 'keluar']), route('surat.edit', $surat), route('surat.keterangan', $this->siswa), route('surat.pindah', $this->siswa), route('surat.pindah-masuk', $this->siswa),
                route('pengumuman.index'), route('pengumuman.edit', $pengumuman), route('hari-libur.index'),
            ],
            'admin kepsek' => [
                route('siswa.index'), route('siswa.show', $this->siswa), route('siswa.induk', $this->siswa), route('guru.index'), route('guru.show', $this->wali), route('kelas.index'), route('kelas.show', $this->kelas), route('tagihan.index'),
                route('tagihan.index', ['status' => 'menunggak', 'kelas_id' => $this->kelas->id, 'q' => 'a']), route('tagihan.show', $tagihan),
                route('pembayaran.index'), route('surat.index'), route('surat.index', ['arah' => 'keluar']), route('surat.cetak', $surat),
                route('tagihan.index', ['surat' => 1]),
            ],
            'admin kepsek guru' => [
                route('absensi.index'), route('absensi.rekap'), route('nilai.index'), route('nilai.edit', [$this->pengajaran, 1]), route('rapor.index'),
                route('rapor.kelas', [$this->kelas, 1]), route('rapor.leger', [$this->kelas, 1]), route('kokurikuler.index'), route('jurnal.index'),
            ],
            'admin kepsek guru siswa' => [route('dashboard'), route('password.edit'), route('rapor.show', $rapor)],
            'admin kepsek siswa' => [route('pembayaran.kuitansi', $bayar)],
        ];
        $users = ['admin' => $this->admin, 'kepsek' => $this->kepsek, 'guru' => $this->wali->user, 'siswa' => $this->siswa->user];

        foreach ($halaman as $berhak => $urls) {
            foreach ($urls as $url) {
                foreach ($users as $role => $user) {
                    $harapan = in_array($role, explode(' ', $berhak), true) ? 200 : 403;
                    $this->assertSame($harapan, $this->actingAs($user)->get($url)->status(), "$role membuka $url");
                }
            }
        }
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('siswa.index'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk();
    }

    public function test_login_dibatasi_dan_akun_nonaktif_ditolak(): void
    {
        $kirim = fn (string $password) => $this->post(route('login'), ['username' => $this->admin->username, 'password' => $password]);

        $this->admin->update(['aktif' => false]);
        $kirim('password')->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->admin->update(['aktif' => true]);
        foreach (range(1, 4) as $_) {
            $kirim('salah');
        }
        $kirim('password')->assertSessionHasErrors('username'); // percobaan keenam terkunci
        $this->assertGuest();

        $this->travel(2)->minutes();
        $kirim('password')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_akun_baru_wajib_ganti_password(): void
    {
        $siswa = Siswa::factory()->create(['nis' => '9001']);
        $this->actingAs($this->admin)->post(route('siswa.akun', $siswa))->assertSessionHas('akunBaru');
        [[, $username, $password]] = session('akunBaru');
        $user = User::firstWhere('username', '9001');

        $this->assertSame('9001', $username);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('password.edit'));
        $this->put(route('password.update'), ['password_lama' => $password, 'password' => 'RahasiaBaru1', 'password_confirmation' => 'RahasiaBaru1'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_akun_massal_per_kelas_hanya_untuk_yang_belum_punya(): void
    {
        $baru = Siswa::factory()->create();
        $this->kelas->siswa()->attach($baru, ['tahun_ajaran_id' => $this->tahun->id]);

        $this->actingAs($this->admin)->post(route('kelas.akun', $this->kelas))
            ->assertSessionHas('akunBaru', fn ($akun) => count($akun) === 1 && $akun[0][1] === $baru->nis);
    }

    public function test_siswa_nonaktif_kehilangan_akses_login(): void
    {
        $this->siswa->update(['status' => 'pindah']);

        $this->assertFalse($this->siswa->user->fresh()->aktif);
    }

    public function test_admin_tidak_bisa_menonaktifkan_diri_sendiri(): void
    {
        $this->actingAs($this->admin)->put(route('akun.toggle', $this->admin))->assertForbidden();
    }

    public function test_siswa_tidak_bisa_melihat_data_siswa_lain(): void
    {
        $this->bayar($this->buatTagihan(), 50000);

        $this->actingAs($this->siswaLain->user);
        $this->get(route('rapor.show', [$this->siswa, $this->tahun, 1]))->assertForbidden();
        $this->get(route('pembayaran.kuitansi', Pembayaran::first()))->assertForbidden();
    }

    public function test_guru_hanya_mengakses_kelas_yang_diajar(): void
    {
        $this->actingAs($this->guruLain->user);

        $this->get(route('absensi.index', ['kelas_id' => $this->kelas->id]))->assertForbidden();
        $this->put(route('absensi.store', $this->kelas), ['tanggal' => '2026-10-15', 'status' => [$this->siswa->id => 'H']])->assertForbidden();
        $this->get(route('nilai.edit', [$this->pengajaran, 1]))->assertForbidden();
        $this->put(route('nilai.update', [$this->pengajaran, 1]), ['nilai' => [$this->siswa->id => ['harian' => 100]]])->assertForbidden();
        $this->get(route('rapor.show', [$this->siswa, $this->tahun, 1]))->assertForbidden();
        $this->put(route('rapor.catatan', [$this->siswa, $this->tahun, 1]), ['catatan' => 'x'])->assertForbidden();
    }

    public function test_kepsek_hanya_membaca(): void
    {
        $this->actingAs($this->kepsek);

        $this->put(route('absensi.store', $this->kelas), ['tanggal' => '2026-10-15', 'status' => [$this->siswa->id => 'H']])->assertForbidden();
        $this->put(route('nilai.update', [$this->pengajaran, 1]), ['nilai' => [$this->siswa->id => ['harian' => 100]]])->assertForbidden();
        $this->post(route('pembayaran.store', $this->buatTagihan()), ['tanggal' => '2026-10-15', 'jumlah' => 1, 'metode' => 'tunai'])->assertForbidden();
        $this->delete(route('siswa.destroy', $this->siswa))->assertForbidden();
    }

    public function test_absensi_tersimpan_bisa_dikoreksi_dan_mengabaikan_siswa_kelas_lain(): void
    {
        $this->actingAs($this->wali->user);
        $kirim = fn (string $status, string $tanggal = '2026-10-15') => $this->put(route('absensi.store', $this->kelas), [
            'tanggal' => $tanggal, 'status' => [$this->siswa->id => $status, $this->siswaLain->id => 'A'],
        ]);

        $kirim('H')->assertSessionHasNoErrors();
        $kirim('S')->assertSessionHasNoErrors();
        $this->assertSame(1, Absensi::count());
        $this->assertDatabaseHas('absensi', ['siswa_id' => $this->siswa->id, 'tanggal' => '2026-10-15', 'status' => 'S']);

        $kirim('H', '2026-10-16')->assertSessionHasErrors('tanggal'); // besok
        $kirim('H', '2026-06-30')->assertSessionHasErrors('tanggal'); // sebelum tahun ajaran
    }

    public function test_nilai_akhir_berbobot_dan_kosong_jika_belum_lengkap(): void
    {
        $this->actingAs($this->wali->user);
        $kirim = fn (array $nilai, int $semester = 1) => $this->put(route('nilai.update', [$this->pengajaran, $semester]), [
            'nilai' => [$this->siswa->id => $nilai, $this->siswaLain->id => ['harian' => 1]],
        ]);

        $kirim(['harian' => 80, 'sts' => 70])->assertSessionHasNoErrors();
        $this->assertNull(Nilai::sole()->akhir);

        $kirim(['harian' => 80, 'sts' => 70, 'sas' => 91])->assertSessionHasNoErrors();
        $this->assertSame(80, Nilai::sole()->akhir); // 40 + 17,5 + 22,75 = 80,25

        $kirim(['harian' => 101])->assertSessionHasErrors();
        $kirim(['harian' => 90], 2)->assertForbidden(); // bukan semester aktif
        $this->actingAs($this->admin);
        $kirim(['harian' => 90], 2)->assertSessionHasNoErrors();
    }

    public function test_rapor_tetap_menampilkan_nilai_setelah_pindah_kelas(): void
    {
        Nilai::create(['siswa_id' => $this->siswa->id, 'mapel_id' => $this->mapel->id, 'tahun_ajaran_id' => $this->tahun->id, 'semester' => 1, 'harian' => 87, 'sts' => 87, 'sas' => 87]);
        $tujuan = $this->buatKelas('1B', $this->guruLain);

        $this->actingAs($this->admin);
        $this->delete(route('kelas.siswa.destroy', [$this->kelas, $this->siswa]));
        $this->post(route('kelas.siswa.store', $tujuan), ['siswa_id' => [$this->siswa->id]])->assertSessionHas('sukses');

        $this->get(route('rapor.show', [$this->siswa, $this->tahun, 1]))->assertOk()->assertSee('1B')->assertSee('87');
    }

    public function test_siswa_hanya_bisa_di_satu_kelas_per_tahun_ajaran(): void
    {
        $this->actingAs($this->admin)->post(route('kelas.siswa.store', $this->buatKelas('1B', $this->guruLain)), ['siswa_id' => [$this->siswa->id]])
            ->assertSessionHas('gagal');

        $this->assertSame(1, $this->siswa->kelas()->count());
    }

    public function test_kelas_baru_mengisi_semua_mapel_dengan_wali(): void
    {
        $this->actingAs($this->admin)->post(route('kelas.store'), [
            'tahun_ajaran_id' => $this->tahun->id, 'nama' => '2A', 'tingkat' => 2, 'wali_guru_id' => $this->guruLain->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($this->guruLain->id, Kelas::firstWhere('nama', '2A')->pengajaran()->sole()->guru_id);
    }

    public function test_hanya_satu_tahun_ajaran_aktif(): void
    {
        $baru = TahunAjaran::create(['tahun_mulai' => 2027]);
        $this->actingAs($this->admin)->put(route('tahun-ajaran.aktif', $baru), ['semester' => 2])->assertSessionHas('sukses');

        $aktif = TahunAjaran::where('aktif', true)->sole();
        $this->assertTrue($aktif->is($baru));
        $this->assertSame(2, $aktif->semester_aktif);
        $this->actingAs($this->wali->user)->put(route('absensi.store', $this->kelas), ['tanggal' => '2026-10-15', 'status' => [$this->siswa->id => 'H']])->assertForbidden();
    }

    public function test_tagihan_massal_aman_diulang(): void
    {
        $kirim = fn () => $this->actingAs($this->admin)->post(route('tagihan.store'), [
            'kelas' => [$this->kelas->id], 'jenis' => 'SPP', 'periode' => '2026-10', 'nominal' => 150000, 'jatuh_tempo' => '2026-10-10',
        ])->assertSessionHas('sukses');

        $kirim();
        $kirim();
        $this->assertSame([$this->siswa->id], Tagihan::pluck('siswa_id')->all());
    }

    public function test_pembayaran_tidak_boleh_melebihi_sisa_dan_pembatalan_mengembalikan_sisa(): void
    {
        $tagihan = $this->buatTagihan(100000);
        $sisa = fn () => Tagihan::denganTerbayar()->find($tagihan->id)->sisa;

        $this->bayar($tagihan, 60000)->assertSessionHasNoErrors();
        $this->bayar($tagihan, 40001)->assertSessionHasErrors('jumlah');
        $this->assertSame(40000, $sisa());
        $this->assertSame(40000, Tagihan::totalSisa(Tagihan::query()));
        $this->put(route('tagihan.update', $tagihan), ['nominal' => 59999, 'jatuh_tempo' => '2026-09-10'])->assertSessionHasErrors('nominal');

        $this->bayar($tagihan, 40000)->assertSessionHasNoErrors();
        $this->assertSame(0, $sisa());
        $this->assertSame(1, Tagihan::lunas()->count());
        $this->assertSame(0, Tagihan::belumLunas()->count());

        $bayar = Pembayaran::latest('id')->first();
        $this->put(route('pembayaran.batal', $bayar), [])->assertSessionHasErrors('alasan_batal');
        $this->put(route('pembayaran.batal', $bayar), ['alasan_batal' => 'salah input'])->assertSessionHas('sukses');
        $this->put(route('pembayaran.batal', $bayar), ['alasan_batal' => 'lagi'])->assertSessionHas('gagal');
        $this->assertSame(40000, $sisa());
        $this->get(route('pembayaran.kuitansi', $bayar))->assertSee('DIBATALKAN');
    }

    public function test_data_yang_punya_riwayat_tidak_bisa_dihapus(): void
    {
        $tagihan = $this->buatTagihan();
        $this->bayar($tagihan, 1000);

        $this->delete(route('tagihan.destroy', $tagihan))->assertSessionHas('gagal');
        $this->delete(route('siswa.destroy', $this->siswa))->assertSessionHas('gagal');
        $this->assertModelExists($this->siswa->user);
        $this->delete(route('siswa.destroy', $this->siswaLain))->assertSessionHas('sukses');
        $this->assertDatabaseMissing('users', ['id' => $this->siswaLain->user_id]);
    }

    public function test_nomor_surat_berurutan_per_arah_dan_tahun(): void
    {
        $this->actingAs($this->admin);
        $kirim = fn (array $data) => $this->post(route('surat.store'), ['tanggal' => '2026-10-15', 'pihak' => 'Dinas', 'perihal' => 'Undangan', ...$data]);

        $kirim(['arah' => 'masuk'])->assertSessionHasErrors('nomor_surat');
        $kirim(['arah' => 'masuk', 'nomor_surat' => 'X/1']);
        $kirim(['arah' => 'keluar']);
        $this->post(route('surat.keterangan', $this->siswa), ['keperluan' => 'beasiswa']);
        $kirim(['arah' => 'keluar', 'tanggal' => '2027-01-02']);

        $kode = config('sekolah.kode');
        $this->assertSame(['X/1', "001/$kode/X/2026", "002/$kode/X/2026", "001/$kode/I/2027"], Surat::orderBy('id')->pluck('nomor_surat')->all());
        $cetak = fn () => $this->get(route('surat.cetak', Surat::whereNotNull('siswa_id')->sole()));
        $cetak()->assertSee('beasiswa')->assertSee('kelas 1A')->assertSee('siswa aktif');

        $this->siswa->update(['agama' => 'Hindu', 'nama_ayah' => 'Made Ayah', 'nama_ibu' => 'Ketut Ibu', 'nama_wali' => 'Made Ayah', 'pekerjaan_ayah' => 'Petani', 'pekerjaan_ibu' => null]);
        $cetak()->assertSee('Agama</td><td>: Hindu', false)->assertSee('Nama ayah</td><td>: Made Ayah', false)
            ->assertSee('Pekerjaan ayah</td><td>: Petani', false)->assertSee('Pekerjaan ibu</td><td>: -', false)
            ->assertSee('Nama ibu</td><td>: Ketut Ibu', false)->assertDontSee('Nama orang tua/wali');
        $this->siswa->update(['nama_wali' => 'Nenek Wayan']);
        $cetak()->assertSee('Nama orang tua/wali</td><td>: Nenek Wayan', false);
        $this->siswa->update(['agama' => null, 'nama_ayah' => null, 'nama_ibu' => null]);
        $cetak()->assertSee('Agama</td><td>: -', false)->assertDontSee('Nama ayah')->assertDontSee('Pekerjaan ayah')->assertSee('Nama orang tua/wali');
    }

    public function test_buku_induk_memuat_riwayat_kelas_nilai_dan_keterangan_keluar(): void
    {
        $kunci = ['siswa_id' => $this->siswa->id, 'mapel_id' => $this->mapel->id, 'tahun_ajaran_id' => $this->tahun->id];
        Nilai::create([...$kunci, 'semester' => 1, 'harian' => 80, 'sts' => 80, 'sas' => 80]);
        Nilai::create([...$kunci, 'semester' => 2, 'harian' => 90, 'sts' => 90, 'sas' => 90]);
        CatatanRapor::create([...collect($kunci)->except('mapel_id')->all(), 'semester' => 2, 'catatan' => 'Baik', 'naik' => true]);
        foreach (['2026-09-01' => 'S', '2026-09-02' => 'S', '2027-02-01' => 'A'] as $tanggal => $status) {
            Absensi::create(['siswa_id' => $this->siswa->id, 'tanggal' => $tanggal, 'status' => $status, 'dicatat_oleh' => $this->admin->id]);
        }
        $tahunDepan = TahunAjaran::create(['tahun_mulai' => 2027, 'semester_aktif' => 1]);
        Kelas::create(['tahun_ajaran_id' => $tahunDepan->id, 'nama' => '2A', 'tingkat' => 2, 'wali_guru_id' => $this->guruLain->id])
            ->siswa()->attach($this->siswa, ['tahun_ajaran_id' => $tahunDepan->id]);
        $this->actingAs($this->admin)->post(route('surat.pindah', $this->siswa), ['sekolah_tujuan' => 'SD Negeri 2 Kota Baru', 'alasan' => 'ikut orang tua', 'ubah_status' => '1']);

        $isi = $this->get(route('siswa.induk', $this->siswa))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/2026\/2027<\/td><td>1A<\/td><td>[^<]+<\/td>\s*<td>Naik ke kelas 2/', $isi);
        $this->assertStringContainsString('Kelas 2A, tahun ajaran 2027/2028', $isi);
        $this->assertMatchesRegularExpression('/Matematika<\/td>\s*<td class="angka">80<\/td>\s*<td class="angka">90<\/td>/', $isi);
        $this->assertMatchesRegularExpression('/Sakit \(hari\)<\/td>\s*<td class="angka">2<\/td>\s*<td class="angka">0<\/td>/', $isi);
        $this->assertMatchesRegularExpression('/Tanpa keterangan \(hari\)<\/td>\s*<td class="angka">0<\/td>\s*<td class="angka">1<\/td>/', $isi);
        $this->assertStringContainsString('Pindah ke SD Negeri 2 Kota Baru dengan alasan ikut orang tua', $isi);
    }

    public function test_surat_pindah_masuk_mencantumkan_sekolah_asal_dan_kelas(): void
    {
        $url = route('surat.pindah-masuk', $this->siswa);
        $this->actingAs($this->kepsek)->post($url, ['sekolah_asal' => 'SD Lama'])->assertForbidden();
        $this->actingAs($this->admin)->get($url)->assertOk()->assertSee('<strong>1A</strong>', false);
        $this->post($url, ['sekolah_asal' => ''])->assertSessionHasErrors('sekolah_asal');
        $this->post($url, ['sekolah_asal' => 'SD Negeri 1 Kota Lama', 'nomor_surat_asal' => '421/07/SD'])->assertRedirect();
        $surat = Surat::sole();
        $this->assertSame(['masuk', 'keluar', 'SD Negeri 1 Kota Lama', '001/'.config('sekolah.kode').'/X/2026'], [$surat->jenis, $surat->arah, $surat->pihak, $surat->nomor_surat]);

        $this->get(route('surat.cetak', $surat))->assertSee('SURAT KETERANGAN PINDAH MASUK')
            ->assertSee('siswa pindahan dari <strong>SD Negeri 1 Kota Lama</strong>', false)->assertSee('kelas 1A, tahun ajaran 2026/2027')
            ->assertSee('nomor 421/07/SD')->assertDontSee('tidak lagi tercatat');
        $this->get(route('siswa.induk', $this->siswa))->assertSee('Pindahan dari')->assertSee('SD Negeri 1 Kota Lama');
        $this->post($url, ['sekolah_asal' => 'SD Lain'])->assertSessionHas('gagal');
        $this->assertSame(1, Surat::count());
        $this->assertSame('aktif', $this->siswa->fresh()->status);
    }

    public function test_surat_pindah_bernomor_dan_menonaktifkan_siswa(): void
    {
        $url = route('surat.pindah', $this->siswa);
        $isi = ['sekolah_tujuan' => 'SD Negeri 2 Kota Baru', 'alasan' => 'mengikuti orang tua pindah tugas'];
        $this->actingAs($this->kepsek)->post($url, $isi)->assertForbidden();
        $this->actingAs($this->admin)->post($url, ['sekolah_tujuan' => ''])->assertSessionHasErrors(['sekolah_tujuan', 'alasan']);

        // Tanpa centang: hanya surat, status tetap aktif.
        $this->post($url, $isi)->assertRedirect();
        $this->assertSame('aktif', $this->siswa->fresh()->status);
        $respons = $this->post($url, [...$isi, 'ubah_status' => '1']);
        $surat = Surat::latest('id')->first();
        $respons->assertRedirect(route('surat.cetak', $surat));
        $this->assertSame(['pindah', 'keluar', 'SD Negeri 2 Kota Baru', '002/'.config('sekolah.kode').'/X/2026'], [$surat->jenis, $surat->arah, $surat->pihak, $surat->nomor_surat]);
        $this->assertSame('pindah', $this->siswa->fresh()->status);
        $this->assertFalse($this->siswa->user->fresh()->aktif);

        $this->get(route('surat.cetak', $surat))->assertOk()->assertSee('PINDAH SEKOLAH')->assertSee('SD Negeri 2 Kota Baru')
            ->assertSee('mengikuti orang tua pindah tugas')->assertSee('Kelas</td><td>: 1A', false)->assertDontSee('siswa aktif');
        $this->post($url, $isi)->assertSessionHas('gagal');
        $this->assertSame(2, Surat::count());
    }

    public function test_beranda_menampilkan_yang_perlu_ditindaklanjuti(): void
    {
        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()
            ->assertSee('1 kelas belum mengisi absensi hari ini')->assertSee(route('absensi.index', ['kelas_id' => $this->kelas->id]), false)
            ->assertSee('2 guru belum dicatat')->assertDontSee('tagihan lewat jatuh tempo')->assertSee('Tambah siswa');
        $this->actingAs($this->wali->user)->get(route('dashboard'))->assertSee('Belum diisi');

        Absensi::create(['siswa_id' => $this->siswa->id, 'tanggal' => today()->toDateString(), 'status' => 'H', 'dicatat_oleh' => $this->admin->id]);
        foreach ([$this->wali, $this->guruLain] as $g) {
            $g->absensi()->create(['tanggal' => today()->toDateString(), 'status' => 'H', 'dicatat_oleh' => $this->admin->id]);
        }
        $this->actingAs($this->admin)->get(route('dashboard'))->assertSee('Tidak ada yang perlu ditindaklanjuti');
        $this->actingAs($this->wali->user)->get(route('dashboard'))->assertSee('Sudah diisi');

        $this->buatTagihan(); // jatuh tempo 10 September, belum dibayar
        $this->actingAs($this->kepsek)->get(route('dashboard'))->assertSee('1 siswa punya tagihan lewat jatuh tempo')->assertDontSee('Tambah siswa');

        $this->travelTo('2026-10-18 08:00'); // Minggu: absensi tidak ditagih
        $this->actingAs($this->admin)->get(route('dashboard'))->assertDontSee('belum mengisi absensi')->assertDontSee('guru belum dicatat');
        $this->actingAs($this->wali->user)->get(route('dashboard'))->assertDontSee('Belum diisi');
    }

    public function test_hari_libur_menghentikan_pengingat_absensi(): void
    {
        $this->actingAs($this->wali->user)->get(route('hari-libur.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('dashboard'))->assertSee('1 kelas belum mengisi absensi');

        $this->post(route('hari-libur.store'), ['mulai' => '2026-10-16', 'selesai' => '2026-10-15', 'keterangan' => 'Terbalik'])->assertSessionHasErrors('selesai');
        $this->post(route('hari-libur.store'), ['mulai' => '2026-10-14', 'selesai' => '2026-10-16', 'keterangan' => 'Libur <b>daerah</b>'])->assertSessionHasNoErrors();
        $libur = HariLibur::sole();
        $this->get(route('hari-libur.index'))->assertSee('14 Okt 2026 s.d. 16 Okt 2026')->assertSee('Libur &lt;b&gt;daerah', false);

        $this->get(route('dashboard'))->assertSee('Libur: Libur &lt;b&gt;daerah', false)
            ->assertDontSee('belum mengisi absensi')->assertDontSee('guru belum dicatat')->assertDontSee('Tidak ada yang perlu');
        $this->get(route('absensi.index', ['kelas_id' => $this->kelas->id]))->assertSee('Absensi tidak perlu diisi');
        $this->get(route('absensi.index', ['kelas_id' => $this->kelas->id, 'tanggal' => '2026-10-13']))->assertDontSee('Absensi tidak perlu diisi');
        $this->get(route('absensi-guru.index'))->assertSee('Absensi tidak perlu diisi');
        $this->actingAs($this->wali->user)->get(route('dashboard'))->assertSee('>Libur</span>', false)->assertDontSee('Belum diisi');

        $this->actingAs($this->admin)->delete(route('hari-libur.destroy', $libur));
        $this->assertModelMissing($libur);
        $this->get(route('dashboard'))->assertSee('1 kelas belum mengisi absensi');
    }

    public function test_rekap_absensi_menghitung_hari_efektif_dan_hari_yang_belum_dicatat(): void
    {
        // Oktober 2026: 27 hari Senin-Sabtu; libur Rabu-Jumat 14-16 Oktober menyisakan 24. Sampai hari ini (15 Oktober) sudah lewat 11.
        HariLibur::create(['mulai' => '2026-10-14', 'selesai' => '2026-10-16', 'keterangan' => 'Libur daerah']);
        $this->assertSame(24, HariLibur::hariEfektif('2026-10-01', '2026-10-31')->count());
        $this->assertSame(['2026-10-13', '2026-10-17'], HariLibur::hariEfektif('2026-10-13', '2026-10-18')->all());

        Absensi::create(['siswa_id' => $this->siswa->id, 'tanggal' => '2026-10-01', 'status' => 'H', 'dicatat_oleh' => $this->admin->id]);
        $tautan = fn ($tanggal) => route('absensi.index', ['kelas_id' => $this->kelas->id, 'tanggal' => $tanggal]);
        $this->actingAs($this->wali->user)->get(route('absensi.rekap', ['kelas_id' => $this->kelas->id, 'bulan' => '2026-10']))->assertOk()
            ->assertSee('Hari efektif: 24 hari')->assertSee('Belum ada absensi pada 10 hari efektif')
            ->assertSee($tautan('2026-10-02'))->assertSee($tautan('2026-10-13'))
            ->assertDontSee($tautan('2026-10-01'))->assertDontSee($tautan('2026-10-14'))->assertDontSee($tautan('2026-10-19'))
            ->assertSee('Cetak daftar hadir');

        // Daftar hadir cetak: 31 kolom tanggal, Minggu (4 Oktober) dan libur (14 Oktober) berarsir.
        Absensi::create(['siswa_id' => $this->siswa->id, 'tanggal' => '2026-10-02', 'status' => 'S', 'dicatat_oleh' => $this->admin->id]);
        $cetak = $this->get(route('absensi.rekap', ['kelas_id' => $this->kelas->id, 'bulan' => '2026-10', 'cetak' => 1]))->assertOk()
            ->assertSee('DAFTAR HADIR SISWA')->assertSee('Oktober 2026')->assertSee('Wali kelas')->assertSee($this->wali->nama)
            ->assertSeeInOrder(['<th class="libur">4</th>', '<th>5</th>', '<th class="libur">14</th>', '<th>31</th>'], false)
            ->assertSeeInOrder([$this->siswa->nama, '<td>✓</td>', '<td>S</td>', '<td></td>', '<td class="libur"></td>'], false)
            ->assertSee('Hari efektif: 24 hari')->assertSee('14 Okt–16 Okt (Libur daerah)');
        $this->assertSame(4 + 31 + 4, substr_count($cetak->getContent(), '</th>')); // No, Nama, Tanggal, Jumlah; 31 tanggal; H/S/I/A
        $this->assertSame(1, preg_match('/<td>1<\/td>\s*<td>1<\/td>\s*<td><\/td>\s*<td><\/td>\s*<\/tr>/', $cetak->getContent())); // H 1, S 1

        $this->actingAs($this->kepsek)->get(route('absensi-guru.rekap', ['bulan' => '2026-10']))->assertOk()
            ->assertSee('Hari efektif: 24 hari')->assertSee('Belum ada absensi pada 11 hari efektif');
        $this->get(route('absensi-guru.rekap', ['bulan' => '2026-09']))->assertSee('Hari efektif: 26 hari')->assertSee('Belum ada absensi pada 26 hari efektif');
    }

    public function test_pengingat_tagihan_lewat_whatsapp(): void
    {
        $nomor = fn (?string $telepon) => (new Siswa(['telepon_wali' => $telepon]))->nomorWhatsapp();
        $this->assertSame(['6281234567890', '6281234567890', '6281234567890', '6281234567890'], array_map($nomor, ['0812-3456-7890', '+62 812 3456 7890', '6281234567890', '81234567890']));
        $this->assertSame([null, null, null], array_map($nomor, [null, '(021) 5551234', '0812']));

        $this->siswa->update(['nama_wali' => 'Bu Sari', 'telepon_wali' => '0812-3456-7890']);
        $tagihan = $this->buatTagihan(); // SPP 2026-09, jatuh tempo 10 September
        $this->bayar($tagihan, 40000);
        $pesan = "Yth. Bapak/Ibu Bu Sari,\n\nKami mengingatkan bahwa tagihan SPP bulan September 2026 atas nama {$this->siswa->nama} sebesar Rp 60.000, jatuh tempo 10 September 2026, belum lunas.";
        $this->get(route('tagihan.index'))->assertSee('https://wa.me/6281234567890?text='.rawurlencode($pesan), false);
        $this->actingAs($this->kepsek)->get(route('tagihan.index'))->assertDontSee('Ingatkan via WA');

        $this->siswa->update(['telepon_wali' => '021-5551234']);
        $this->actingAs($this->admin)->get(route('tagihan.index'))->assertDontSee('Ingatkan via WA');
        $this->siswa->update(['telepon_wali' => '0812-3456-7890']);
        $this->bayar($tagihan, 60000);
        $this->get(route('tagihan.index'))->assertSee('Lunas')->assertDontSee('Ingatkan via WA');
    }

    public function test_siswa_alpa_bisa_dikabarkan_ke_wali_lewat_whatsapp(): void
    {
        $this->siswa->update(['nama_wali' => 'Pak Budi', 'telepon_wali' => '081234567890']);
        $halaman = fn () => $this->get(route('absensi.index', ['kelas_id' => $this->kelas->id]));
        $this->actingAs($this->wali->user)->put(route('absensi.store', $this->kelas), ['tanggal' => '2026-10-15', 'status' => [$this->siswa->id => 'A']])->assertSessionHasNoErrors();

        $pesan = "Yth. Bapak/Ibu Pak Budi,\n\nKami memberitahukan bahwa ananda {$this->siswa->nama} (kelas 1A) tidak hadir di sekolah tanpa keterangan pada hari Kamis, 15 Oktober 2026."
            ." Mohon sampaikan alasan ketidakhadirannya kepada wali kelas.\n\nTerima kasih.\n".config('sekolah.nama');
        $halaman()->assertSee('https://wa.me/6281234567890?text='.rawurlencode($pesan), false);
        $this->actingAs($this->kepsek);
        $halaman()->assertOk()->assertDontSee('Kabari wali via WA'); // kepala sekolah hanya melihat

        $this->actingAs($this->wali->user)->put(route('absensi.store', $this->kelas), ['tanggal' => '2026-10-15', 'status' => [$this->siswa->id => 'S']]);
        $halaman()->assertDontSee('Kabari wali via WA');
    }

    public function test_beranda_guru_dan_siswa_menampilkan_jadwal_hari_ini(): void
    {
        // Hari ini Kamis (4) pukul 08.00.
        Jadwal::create(['pengajaran_id' => $this->pengajaran->id, 'hari' => 4, 'mulai' => '07:30', 'selesai' => '08:40']);
        Jadwal::create(['pengajaran_id' => $this->pengajaran->id, 'hari' => 4, 'mulai' => '10:10', 'selesai' => '11:20']);
        Jadwal::create(['pengajaran_id' => $this->pengajaran->id, 'hari' => 5, 'mulai' => '13:00', 'selesai' => '14:00']);

        $this->actingAs($this->wali->user)->get(route('dashboard'))->assertSee('Jadwal mengajar hari ini')
            ->assertSeeInOrder(['07:30-08:40', 'Matematika', '1A', 'Sedang berlangsung', '10:10-11:20'])->assertDontSee('13:00-14:00');
        $this->actingAs($this->guruLain->user)->get(route('dashboard'))->assertSee('Tidak ada jadwal hari ini');
        $this->actingAs($this->siswa->user)->get(route('dashboard'))->assertSee('Jadwal hari ini')
            ->assertSeeInOrder(['07:30-08:40', 'Matematika', $this->wali->nama])->assertDontSee('13:00-14:00');
        $this->actingAs($this->siswaLain->user)->get(route('dashboard'))->assertSee('Tidak ada jadwal hari ini'); // belum punya kelas

        HariLibur::create(['mulai' => '2026-10-15', 'selesai' => '2026-10-15', 'keterangan' => 'Rapat guru']);
        $this->actingAs($this->siswa->user)->get(route('dashboard'))->assertSee('Hari ini libur: Rapat guru')->assertDontSee('07:30-08:40');
        $this->travelTo('2026-10-18 08:00'); // Minggu
        $this->actingAs($this->wali->user)->get(route('dashboard'))->assertSee('Hari ini libur.');
    }

    public function test_jurnal_mengajar_diisi_guru_dan_dilihat_kepala_sekolah(): void
    {
        Jadwal::create(['pengajaran_id' => $this->pengajaran->id, 'hari' => 4, 'mulai' => '07:30', 'selesai' => '08:40']);
        $isi = ['pengajaran_id' => $this->pengajaran->id, 'tanggal' => '2026-10-15', 'materi' => 'Penjumlahan bersusun', 'catatan' => 'Budi perlu <b>latihan</b>'];
        $tautan = route('jurnal.index', ['pengajaran_id' => $this->pengajaran->id, 'tanggal' => '2026-10-15']);

        $this->actingAs($this->wali->user)->get(route('dashboard'))->assertSee($tautan);
        $this->put(route('jurnal.store'), [...$isi, 'tanggal' => '2026-10-16'])->assertSessionHasErrors('tanggal'); // belum terjadi
        $this->actingAs($this->guruLain->user)->put(route('jurnal.store'), $isi)->assertSessionHasErrors('pengajaran_id'); // bukan mapelnya
        $this->actingAs($this->wali->user)->put(route('jurnal.store'), $isi)->assertSessionHasNoErrors()->assertRedirect(route('jurnal.index', ['bulan' => '2026-10']));
        $this->put(route('jurnal.store'), [...$isi, 'materi' => 'Pengurangan bersusun'])->assertSessionHasNoErrors(); // menyimpan ulang = mengubah
        $jurnal = JurnalMengajar::sole();
        $this->assertSame(['Pengurangan bersusun', $this->wali->id], [$jurnal->materi, $jurnal->guru_id]);

        $this->get(route('dashboard'))->assertSee('Terisi')->assertDontSee($tautan);
        $this->get($tautan)->assertSee('Ubah jurnal')->assertSee('value="Pengurangan bersusun"', false);
        $this->get(route('jurnal.index'))->assertSee('Pengurangan bersusun')->assertSee('Budi perlu &lt;b&gt;latihan', false);
        $this->actingAs($this->guruLain->user)->get(route('jurnal.index'))->assertDontSee('Pengurangan bersusun');
        $this->delete(route('jurnal.destroy', $jurnal))->assertForbidden();

        $this->actingAs($this->kepsek)->get(route('jurnal.index', ['guru_id' => $this->wali->id]))->assertSee('Pengurangan bersusun')
            ->assertSee($this->wali->nama)->assertDontSee('Isi jurnal')->assertDontSee('Hapus');
        $this->get(route('jurnal.index', ['guru_id' => $this->guruLain->id]))->assertDontSee('Pengurangan bersusun');
        $this->get(route('jurnal.index', ['ekspor' => 1]))->assertOk()->assertDownload('jurnal-mengajar-2026-10.xlsx');
        $this->put(route('jurnal.store'), $isi)->assertForbidden();

        $this->actingAs($this->wali->user)->delete(route('jurnal.destroy', $jurnal));
        $this->assertModelMissing($jurnal);
    }

    public function test_rekap_keterisian_jurnal_per_guru(): void
    {
        // Senin dan Kamis; dua jam Kamis tetap satu pertemuan. Sampai 15 Oktober: Senin 5, 12 dan Kamis 1, 8, 15 = 5 pertemuan.
        foreach ([[1, '07:30', '08:40'], [4, '07:30', '08:40'], [4, '10:10', '11:20']] as [$hari, $mulai, $selesai]) {
            Jadwal::create(['pengajaran_id' => $this->pengajaran->id, 'hari' => $hari, 'mulai' => $mulai, 'selesai' => $selesai]);
        }
        foreach (['2026-10-01', '2026-10-12', '2026-10-13'] as $tanggal) { // 13 Oktober Selasa: tidak terjadwal, tidak dihitung
            JurnalMengajar::create(['pengajaran_id' => $this->pengajaran->id, 'guru_id' => $this->wali->id, 'tanggal' => $tanggal, 'materi' => 'Bilangan']);
        }
        $baris = fn ($wajib, $terisi, $persen) => ["{$this->wali->nama}</td><td class=\"angka\">{$wajib}</td><td class=\"angka\">{$terisi}</td>", "{$persen}%"];

        $this->actingAs($this->kepsek)->get(route('jurnal.index', ['bulan' => '2026-10']))->assertSee('Keterisian jurnal Oktober 2026')
            ->assertSeeInOrder($baris(5, 2, 40), false)->assertDontSee($this->guruLain->nama.'</td><td class="angka">', false);
        HariLibur::create(['mulai' => '2026-10-08', 'selesai' => '2026-10-08', 'keterangan' => 'Libur']);
        $this->get(route('jurnal.index', ['bulan' => '2026-10']))->assertSeeInOrder($baris(4, 2, 50), false);
        $this->get(route('jurnal.index', ['bulan' => '2026-11']))->assertDontSee('Keterisian jurnal'); // belum terjadi
        $this->actingAs($this->wali->user)->get(route('jurnal.index', ['bulan' => '2026-10']))->assertDontSee('Keterisian jurnal');
    }

    public function test_profil_siswa_merangkum_kelas_absensi_dan_tagihan(): void
    {
        $this->siswa->update(['nama_wali' => 'Bu Sari', 'telepon_wali' => '081234567890', 'nama_ayah' => 'Pak Andi', 'pekerjaan_ayah' => 'Petani']);
        foreach (['2026-10-12' => 'S', '2026-10-13' => 'A', '2026-10-14' => 'H', '2026-06-10' => 'A'] as $tanggal => $status) { // Juni: semester lalu
            Absensi::create(['siswa_id' => $this->siswa->id, 'tanggal' => $tanggal, 'status' => $status, 'dicatat_oleh' => $this->admin->id]);
        }
        $lunas = Tagihan::create(['siswa_id' => $this->siswa->id, 'jenis' => 'Buku', 'periode' => '2026-08', 'nominal' => 50000, 'jatuh_tempo' => '2026-08-10']);
        $this->bayar($lunas, 50000);
        $this->bayar($this->buatTagihan(100000), 40000);
        Tagihan::create(['siswa_id' => $this->siswa->id, 'jenis' => 'SPP', 'periode' => '2026-10', 'nominal' => 75000, 'jatuh_tempo' => '2026-10-20']);

        $this->actingAs($this->kepsek)->get(route('siswa.index'))->assertSee(route('siswa.show', $this->siswa));
        $this->get(route('siswa.show', $this->siswa))->assertOk()
            ->assertSee('Kelas 1A, wali kelas '.$this->wali->nama)->assertSee('Pak Andi')->assertSee('Petani')->assertSee('https://wa.me/6281234567890?text=', false)
            ->assertSeeInOrder(['Hadir', '1 hari', 'Sakit', '1 hari', 'Izin', '0 hari', 'Alpa', '1 hari'])
            ->assertSeeInOrder(['SPP 2026-09', 'Rp 60.000', 'Menunggak', 'SPP 2026-10', 'Rp 75.000', 'Belum lunas', 'Total', 'Rp 135.000'])
            ->assertDontSee('Buku 2026-08')->assertDontSee('Ingatkan via WA')->assertDontSee('Hapus siswa');
        $this->actingAs($this->admin)->get(route('siswa.show', $this->siswa))->assertSee('Ingatkan via WA')->assertSee('Surat pindah')->assertSee('Hapus siswa');

        $baru = Siswa::factory()->create();
        $this->delete(route('siswa.destroy', $baru))->assertRedirect(route('siswa.index'));
        $this->get(route('siswa.show', $this->siswaLain))->assertOk()->assertSee('Tidak terdaftar di kelas')->assertSee('Tidak ada tagihan yang belum lunas');
    }

    public function test_profil_guru_merangkum_mengajar_kehadiran_dan_jurnal(): void
    {
        $this->wali->update(['telepon' => '0813-1111-2222']);
        foreach ([[1, '07:30'], [4, '07:30'], [4, '10:10']] as [$hari, $mulai]) {
            Jadwal::create(['pengajaran_id' => $this->pengajaran->id, 'hari' => $hari, 'mulai' => $mulai, 'selesai' => Carbon::parse($mulai)->addMinutes(70)->format('H:i')]);
        }
        foreach (['2026-10-01' => 'H', '2026-10-02' => 'S', '2026-09-30' => 'A'] as $tanggal => $status) { // September: bulan lalu
            $this->wali->absensi()->create(['tanggal' => $tanggal, 'status' => $status, 'dicatat_oleh' => $this->admin->id]);
        }
        JurnalMengajar::create(['pengajaran_id' => $this->pengajaran->id, 'guru_id' => $this->wali->id, 'tanggal' => '2026-10-01', 'materi' => 'Bilangan']);

        $this->actingAs($this->kepsek)->get(route('guru.index'))->assertSee(route('guru.show', $this->wali));
        // Sampai 15 Oktober: Senin 5, 12 dan Kamis 1, 8, 15 = 5 pertemuan, satu berjurnal.
        $this->get(route('guru.show', $this->wali))->assertOk()
            ->assertSee('Wali kelas 1A')->assertSee('https://wa.me/6281311112222?text=', false)
            ->assertSeeInOrder(['1A', 'Matematika', '3', 'Total', '3'])
            ->assertSeeInOrder(['Hadir', '1 hari', 'Sakit', '1 hari', 'Izin', '0 hari', 'Alpa', '0 hari'])
            ->assertSeeInOrder(['Pertemuan sampai hari ini', '5', 'Berjurnal', '1', '20%'])->assertDontSee('Hapus guru');
        $this->get(route('guru.show', $this->guruLain))->assertSee('Belum mengajar mata pelajaran')->assertSee('Belum ada pertemuan terjadwal');

        $this->actingAs($this->admin)->get(route('guru.show', $this->wali))->assertSee('Hapus guru')->assertSee('Reset password akun');
        $this->delete(route('guru.destroy', Guru::factory()->create()))->assertRedirect(route('guru.index'));
    }

    public function test_cari_siswa_dan_guru_dari_menu_samping(): void
    {
        $this->siswa->update(['nama' => 'Qoxi Anak', 'nis' => '77001']);
        $this->siswaLain->update(['nama' => 'Qoxi Lulus', 'status' => 'lulus']);
        $this->wali->update(['nama' => 'Qoxi Guru', 'nip' => '88800101']);

        $this->actingAs($this->kepsek)->get(route('dashboard'))->assertSee('role="search"', false);
        $this->get(route('cari', ['q' => 'qoxi']))->assertOk()->assertSee('2 siswa dan 1 guru')
            ->assertSeeInOrder(['Qoxi Anak', '1A', 'Aktif', 'Qoxi Lulus', 'Lulus', 'Guru', 'Qoxi Guru'])
            ->assertSee('value="qoxi"', false);
        $this->get(route('cari', ['q' => '77001']))->assertRedirect(route('siswa.show', $this->siswa));
        $this->get(route('cari', ['q' => '8880']))->assertRedirect(route('guru.show', $this->wali));
        $this->get(route('cari', ['q' => '<b>tidak ada']))->assertSee('Tidak ada siswa atau guru')->assertSee('&lt;b&gt;tidak ada', false);
        $this->get(route('cari'))->assertSessionHasErrors('q');

        $this->actingAs($this->wali->user)->get(route('dashboard'))->assertDontSee('role="search"', false);
        $this->get(route('cari', ['q' => 'qoxi']))->assertForbidden();
    }

    public function test_beranda_siswa_meringkas_kehadiran_tagihan_dan_rapor(): void
    {
        $beranda = fn () => $this->actingAs($this->siswa->user)->get(route('dashboard'))->assertOk();
        $beranda()->assertSeeInOrder(['Ringkasan', 'Kehadiran hari ini', 'Belum dicatat', 'Tagihan belum lunas', 'Rp 0', 'Rapor terbaru', 'Belum ada yang terbit'])
            ->assertSee('Kelas 1A, wali kelas '.$this->wali->nama);

        Absensi::create(['siswa_id' => $this->siswa->id, 'tanggal' => today(), 'status' => 'S', 'dicatat_oleh' => $this->admin->id]);
        $this->bayar($this->buatTagihan(100000), 40000); // jatuh tempo September: lewat
        Tagihan::create(['siswa_id' => $this->siswa->id, 'jenis' => 'SPP', 'periode' => '2026-11', 'nominal' => 75000, 'jatuh_tempo' => '2026-11-10']);
        $this->kelas->update(['rapor_terbit_1' => now()]);

        $beranda()->assertSeeInOrder(['Kehadiran hari ini', 'Sakit', 'Tagihan belum lunas', 'Rp 135.000', '1 lewat jatuh tempo',
            'Rapor terbaru', 'Semester 1 '.$this->tahun->nama])
            ->assertSee(route('rapor.show', [$this->siswa, $this->tahun, 1]))
            ->assertSeeInOrder(['SPP 2026-11', 'Rp 75.000', 'SPP 2026-09', 'Rp 60.000', 'Lewat jatuh tempo']);

        HariLibur::create(['mulai' => today(), 'selesai' => today(), 'keterangan' => 'Libur sekolah']);
        Absensi::query()->delete();
        $beranda()->assertSeeInOrder(['Kehadiran hari ini', 'Libur']);
    }

    public function test_beranda_menandai_siswa_yang_sering_alpa(): void
    {
        $this->siswa->update(['nama_wali' => 'Bu Sari', 'telepon_wali' => '081234567890']);
        $dua = Siswa::factory()->create(['nama' => 'Dua Kali']);
        $lulus = Siswa::factory()->create(['nama' => 'Sudah Lulus', 'status' => 'lulus']);
        $this->kelas->siswa()->attach([$dua->id, $lulus->id], ['tahun_ajaran_id' => $this->tahun->id]);
        $alpa = ['2026-09-16', '2026-10-01', '2026-10-14'];
        foreach ([$this->siswa->id => $alpa, $lulus->id => $alpa, $dua->id => ['2026-09-15', '2026-10-01', '2026-10-14']] as $id => $tanggal) {
            foreach ($tanggal as $t) { // 15 September sudah di luar 30 hari terakhir
                Absensi::create(['siswa_id' => $id, 'tanggal' => $t, 'status' => 'A', 'dicatat_oleh' => $this->admin->id]);
            }
        }
        Absensi::create(['siswa_id' => $dua->id, 'tanggal' => '2026-10-02', 'status' => 'S', 'dicatat_oleh' => $this->admin->id]);

        $this->actingAs($this->kepsek)->get(route('dashboard'))
            ->assertSee('1 siswa alpa 3 kali atau lebih dalam 30 hari terakhir')->assertSee(route('siswa.show', $this->siswa))
            ->assertSee($this->siswa->nama.'</a> (1A, 3x)', false)->assertDontSee('Dua Kali')->assertDontSee('Sudah Lulus');
        $this->actingAs($this->wali->user)->get(route('dashboard'))
            ->assertSeeInOrder(['Siswa perwalian yang sering alpa', $this->siswa->nama, '1A', '3 hari', '14 Okt 2026', 'Hubungi wali via WA'])
            ->assertSee('https://wa.me/6281234567890?text=', false)->assertSee(rawurlencode('sebanyak 3 hari dalam 30 hari terakhir, terakhir pada Rabu, 14 Oktober 2026'), false);
        $this->actingAs($this->guruLain->user)->get(route('dashboard'))->assertDontSee('Siswa perwalian yang sering alpa');
    }

    public function test_satu_pengingat_wa_untuk_semua_tagihan_siswa(): void
    {
        $this->siswa->update(['nama_wali' => 'Bu Sari', 'telepon_wali' => '081234567890']);
        $this->bayar($this->buatTagihan(100000), 40000);
        $this->actingAs($this->admin)->get(route('siswa.show', $this->siswa))->assertDontSee('Ingatkan semua tagihan via WA');

        Tagihan::create(['siswa_id' => $this->siswa->id, 'jenis' => 'SPP', 'periode' => '2026-10', 'nominal' => 75000, 'jatuh_tempo' => '2026-10-20']);
        $pesan = "tagihan atas nama {$this->siswa->nama} berikut belum lunas:\n- SPP September 2026: Rp 60.000 (jatuh tempo 10 September 2026)\n"
            ."- SPP Oktober 2026: Rp 75.000 (jatuh tempo 20 Oktober 2026)\nTotal Rp 135.000.";
        $this->get(route('siswa.show', $this->siswa))->assertSee('Ingatkan semua tagihan via WA')->assertSee('Satu pesan berisi 2 tagihan')
            ->assertSee(rawurlencode($pesan), false);
        $this->get(route('tagihan.index'))->assertSee(route('siswa.show', $this->siswa));
        $this->actingAs($this->kepsek)->get(route('siswa.show', $this->siswa))->assertDontSee('Ingatkan semua tagihan via WA');
    }

    public function test_cetak_kartu_pelajar_satu_kelas_atau_satu_siswa(): void
    {
        $this->siswa->update(['nama' => 'Budi Kartu', 'nis' => '26999', 'nisn' => '0123456789', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '2019-03-05']);
        $kedua = Siswa::factory()->create(['nama' => 'Ani Kartu']);
        $pindah = Siswa::factory()->create(['nama' => 'Sudah Pindah', 'status' => 'pindah']);
        $this->kelas->siswa()->attach([$kedua->id, $pindah->id], ['tahun_ajaran_id' => $this->tahun->id]);

        $this->actingAs($this->admin)->get(route('kelas.show', $this->kelas))->assertSee(route('kelas.kartu', $this->kelas));
        $this->get(route('siswa.show', $this->siswa))->assertSee(route('kelas.kartu', [$this->kelas, 'siswa_id' => $this->siswa->id]));
        $this->get(route('kelas.kartu', $this->kelas))->assertOk()->assertSee('2 kartu')
            ->assertSeeInOrder(['Kartu Pelajar', config('sekolah.nama'), 'Ani Kartu', 'Kartu Pelajar', 'Budi Kartu', '26999 / 0123456789', 'Bandung, 05 Maret 2019',
                'Kelas 1A', 'Tahun ajaran '.$this->tahun->nama])
            ->assertDontSee('Sudah Pindah');
        $this->get(route('kelas.kartu', [$this->kelas, 'siswa_id' => $this->siswa->id]))->assertSee('1 kartu')->assertSee('Budi Kartu')->assertDontSee('Ani Kartu');
        $this->get(route('kelas.kartu', [$this->kelas, 'siswa_id' => $pindah->id]))->assertNotFound();
    }

    public function test_log_aktivitas_keuangan(): void
    {
        $this->actingAs($this->admin)->post(route('tagihan.store'), [
            'kelas' => [$this->kelas->id], 'jenis' => 'SPP', 'periode' => '2026-10', 'nominal' => 150000, 'jatuh_tempo' => '2026-10-10',
        ]);
        $this->travel(1)->minutes(); // urutan log mengikuti waktu
        $tagihan = Tagihan::sole();
        $this->put(route('tagihan.update', $tagihan), ['nominal' => 120000, 'jatuh_tempo' => '2026-10-10'])->assertSessionHas('sukses');
        $this->put(route('tagihan.update', $tagihan), ['nominal' => 120000, 'jatuh_tempo' => '2026-10-10'])->assertSessionHas('sukses'); // tanpa perubahan, tanpa log
        $this->travel(1)->minutes();
        $this->bayar($tagihan, 20000);
        $this->travel(1)->minutes();
        $this->put(route('pembayaran.batal', Pembayaran::sole()), ['alasan_batal' => 'Salah siswa']);
        $this->travel(1)->minutes();
        $this->delete(route('tagihan.destroy', $tagihan))->assertSessionHas('gagal'); // sudah ada pembayaran, log ikut batal
        $this->travel(1)->minutes();
        $lepas = $this->buatTagihan();
        $this->delete(route('tagihan.destroy', $lepas))->assertSessionHas('sukses');

        $this->assertSame(['Tagihan dibuat', 'Tagihan diubah', 'Tagihan dihapus'], LogKeuangan::orderBy('id')->pluck('aksi')->all());
        $this->assertStringContainsString('nominal Rp 150.000 menjadi Rp 120.000', LogKeuangan::where('aksi', 'Tagihan diubah')->sole()->uraian);

        $this->actingAs($this->kepsek)->get(route('log-keuangan.index'))->assertOk()
            ->assertSeeInOrder(['Tagihan dihapus', 'Pembayaran dibatalkan', 'Salah siswa', 'Pembayaran dicatat', Pembayaran::sole()->nomor, 'Tagihan diubah', 'Tagihan dibuat'])
            ->assertViewHas('log', fn ($l) => $l->total() === 5 && $l->pluck('petugas')->unique()->all() === [$this->admin->name]);
        $this->get(route('log-keuangan.index', ['bulan' => '2026-09']))->assertViewHas('log', fn ($l) => $l->total() === 0);
        $this->get(route('log-keuangan.index', ['ekspor' => 1]))->assertOk()->assertDownload();
        $this->actingAs($this->wali->user)->get(route('log-keuangan.index'))->assertForbidden();
    }

    public function test_izin_dari_orang_tua_diputuskan_wali_kelas(): void
    {
        $ajukan = fn (array $ubah = []) => $this->post(route('izin.store'), [...['jenis' => 'I', 'mulai' => '2026-10-13', 'selesai' => '2026-10-16', 'alasan' => 'Acara keluarga'], ...$ubah]);
        $this->actingAs($this->siswa->user);
        $ajukan(['mulai' => '2026-10-01'])->assertSessionHasErrors('mulai'); // lebih dari 7 hari ke belakang
        $ajukan(['selesai' => '2026-10-30'])->assertSessionHasErrors('selesai'); // lebih dari 14 hari
        $ajukan(['selesai' => '2026-10-12'])->assertSessionHasErrors('selesai');
        $ajukan()->assertSessionHas('sukses');
        $this->get(route('dashboard'))->assertSee('Kabari wali kelas via WA')
            ->assertSee('https://wa.me/'.WhatsApp::nomor($this->wali->telepon).'?text='.rawurlencode("Yth. Bapak/Ibu {$this->wali->nama},"), false)
            ->assertSee(rawurlencode('Mohon izin, ananda izin pada 13 Okt 2026 s.d. 16 Okt 2026: Acara keluarga.'), false);
        $this->wali->update(['telepon' => null]);
        $this->get(route('dashboard'))->assertDontSee('Kabari wali kelas via WA');
        $ajukan(['mulai' => '2026-10-16', 'selesai' => '2026-10-17'])->assertSessionHasErrors('mulai'); // bertumpuk
        $ajukan(['jenis' => 'S', 'mulai' => '2026-10-20', 'selesai' => '2026-10-20'])->assertSessionHas('sukses');
        $this->delete(route('izin.destroy', Izin::where('mulai', '2026-10-20')->sole()))->assertSessionHas('sukses');
        $izin = Izin::sole();
        $this->actingAs($this->siswaLain->user)->delete(route('izin.destroy', $izin))->assertForbidden();
        $ajukan()->assertSessionHas('gagal'); // belum terdaftar di kelas
        $this->actingAs($this->wali->user)->post(route('izin.store'))->assertForbidden();

        foreach (['2026-10-13' => 'A', '2026-10-14' => 'H'] as $tanggal => $status) {
            Absensi::create(['siswa_id' => $this->siswa->id, 'tanggal' => $tanggal, 'status' => $status, 'dicatat_oleh' => $this->wali->user_id]);
        }
        $this->kelas->pengajaran()->create(['mapel_id' => Mapel::create(['kode' => 'IPA', 'nama' => 'IPA', 'kkm' => 70, 'urutan' => 2])->id, 'guru_id' => $this->guruLain->id]);
        $this->actingAs($this->guruLain->user)->get(route('absensi.index', ['kelas_id' => $this->kelas->id]))->assertOk()->assertSee('Diputuskan wali kelas');
        $this->put(route('izin.putus', $izin), ['status' => 'disetujui'])->assertForbidden();
        $this->actingAs($this->kepsek)->put(route('izin.putus', $izin), ['status' => 'disetujui'])->assertForbidden();

        $this->actingAs($this->admin)->get(route('dashboard'))->assertSee('1 pengajuan izin dari orang tua menunggu keputusan')
            ->assertViewHas('izinMenunggu', fn ($k) => $k->keys()->all() === [$this->kelas->id]);
        $this->actingAs($this->wali->user)->get(route('dashboard'))->assertViewHas('izinMenunggu', fn ($i) => $i->modelKeys() === [$izin->id])->assertSee('Acara keluarga');
        $this->put(route('izin.putus', $izin), ['status' => 'disetujui'])->assertSessionHas('sukses');
        $this->put(route('izin.putus', $izin), ['status' => 'ditolak'])->assertSessionHas('gagal');
        $this->assertSame(['2026-10-13' => 'I', '2026-10-14' => 'H'], Absensi::orderBy('tanggal')->get()->mapWithKeys(fn ($a) => [$a->tanggal->toDateString() => $a->status])->all());
        $this->assertSame('Acara keluarga', Absensi::where('tanggal', '2026-10-13')->sole()->keterangan);
        // Tanggal yang belum diabsen tidak dibuat, tetapi formulirnya terisi dari izin.
        $this->get(route('absensi.index', ['kelas_id' => $this->kelas->id, 'tanggal' => '2026-10-15']))->assertSee('Izin disetujui, dari orang tua')
            ->assertSee('value="I" checked', false)->assertSee('value="Acara keluarga"', false);
        $this->get(route('dashboard'))->assertViewHas('izinMenunggu', fn ($i) => $i->isEmpty());
        $this->actingAs($this->kepsek)->get(route('dashboard'))->assertViewHas('izinMenunggu', fn ($k) => $k->isEmpty());

        $this->actingAs($this->siswa->user);
        $ajukan(['jenis' => 'S', 'mulai' => '2026-10-19', 'selesai' => '2026-10-19', 'alasan' => 'Demam']);
        $this->actingAs($this->admin)->put(route('izin.putus', Izin::where('alasan', 'Demam')->sole()), ['status' => 'ditolak', 'catatan' => 'Mohon surat dokter'])->assertSessionHas('sukses');
        $this->actingAs($this->siswa->user)->get(route('dashboard'))->assertSee('Disetujui')->assertSee('Mohon surat dokter');
        $this->delete(route('izin.destroy', $izin))->assertSessionHas('gagal');
    }

    public function test_catatan_prestasi_dan_pelanggaran(): void
    {
        $catat = fn (array $ubah = []) => $this->post(route('catatan-siswa.store', $this->kelas), [...['siswa_id' => $this->siswa->id, 'tanggal' => '2026-10-12',
            'jenis' => 'prestasi', 'uraian' => 'Juara 1 lomba mewarnai', 'tingkat' => 'Kecamatan'], ...$ubah]);
        $this->kelas->pengajaran()->create(['mapel_id' => Mapel::create(['kode' => 'IPA', 'nama' => 'IPA', 'kkm' => 70, 'urutan' => 2])->id, 'guru_id' => $this->guruLain->id]);

        $this->actingAs($this->guruLain->user); // guru mapel di kelas ini
        $catat(['tingkat' => null])->assertSessionHasErrors('tingkat');
        $catat(['siswa_id' => $this->siswaLain->id])->assertSessionHasErrors('siswa_id'); // bukan anggota kelas
        $catat(['tanggal' => '2026-10-16'])->assertSessionHasErrors('tanggal');
        $catat()->assertSessionHas('sukses');
        $this->actingAs($this->wali->user);
        $catat(['jenis' => 'pelanggaran', 'uraian' => 'Bertengkar saat istirahat', 'tindak_lanjut' => 'Orang tua dihubungi', 'tingkat' => 'Nasional'])->assertSessionHas('sukses');
        $pelanggaran = CatatanSiswa::where('jenis', 'pelanggaran')->sole();
        $this->assertNull($pelanggaran->tingkat);

        $this->get(route('catatan-siswa.index', ['jenis' => 'prestasi']))->assertOk()->assertSee('Juara 1 lomba mewarnai')->assertDontSee('Bertengkar saat istirahat');
        $this->delete(route('catatan-siswa.destroy', CatatanSiswa::where('jenis', 'prestasi')->sole()))->assertForbidden(); // milik guru lain
        $lain = $this->buatKelas('2A', Guru::factory()->create());
        $this->post(route('catatan-siswa.store', $lain), [])->assertForbidden();
        $this->get(route('catatan-siswa.index', ['kelas_id' => $lain->id]))->assertForbidden();

        $this->actingAs($this->kepsek)->post(route('catatan-siswa.store', $this->kelas), [])->assertForbidden();
        $this->get(route('catatan-siswa.index', ['kelas_id' => $this->kelas->id]))->assertOk()->assertDontSee('Catat untuk kelas');
        $this->get(route('siswa.show', $this->siswa))->assertSee('Juara 1 lomba mewarnai')->assertSee('Orang tua dihubungi');
        $this->get(route('siswa.induk', $this->siswa))->assertSee('Juara 1 lomba mewarnai')->assertDontSee('Bertengkar saat istirahat');
        $this->actingAs($this->siswa->user)->get(route('catatan-siswa.index'))->assertForbidden();
        $this->get(route('dashboard'))->assertSee('Juara 1 lomba mewarnai (tingkat Kecamatan, kelas 1A)')->assertDontSee('Bertengkar saat istirahat');

        $this->actingAs($this->wali->user)->delete(route('catatan-siswa.destroy', $pelanggaran))->assertSessionHas('sukses');
        $this->actingAs($this->admin)->delete(route('siswa.destroy', $this->siswa))->assertSessionHas('gagal'); // masih punya prestasi
    }

    public function test_bukti_izin_privat_dan_ikut_terhapus(): void
    {
        Storage::fake('local');
        $ajukan = fn ($bukti, string $mulai = '2026-10-15') => $this->post(route('izin.store'), ['jenis' => 'S', 'mulai' => $mulai, 'selesai' => $mulai, 'alasan' => 'Demam', 'bukti' => $bukti]);
        $png = fn () => UploadedFile::fake()->createWithContent('surat-dokter.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        $this->actingAs($this->siswa->user);
        $ajukan(UploadedFile::fake()->create('surat.exe', 10))->assertSessionHasErrors('bukti');
        $ajukan($png())->assertSessionHas('sukses');
        $izin = Izin::sole();
        Storage::disk('local')->assertExists($izin->bukti);
        $this->assertStringStartsWith('izin/', $izin->bukti);
        $this->get(route('dashboard'))->assertSee(route('izin.bukti', $izin));
        $this->get(route('izin.bukti', $izin))->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->actingAs($this->siswaLain->user)->get(route('izin.bukti', $izin))->assertForbidden();
        $this->actingAs($this->guruLain->user)->get(route('izin.bukti', $izin))->assertForbidden();
        $this->actingAs($this->wali->user)->get(route('izin.bukti', $izin))->assertOk();
        $this->get(route('absensi.index', ['kelas_id' => $this->kelas->id]))->assertSee(route('izin.bukti', $izin));
        $this->actingAs($this->kepsek)->get(route('izin.bukti', $izin))->assertOk();

        $this->actingAs($this->siswa->user)->delete(route('izin.destroy', $izin))->assertSessionHas('sukses');
        Storage::disk('local')->assertMissing($izin->bukti);
        $ajukan(null, '2026-10-14')->assertSessionHas('sukses'); // tanpa bukti tetap bisa
        $this->get(route('izin.bukti', Izin::sole()))->assertNotFound();
    }
}
