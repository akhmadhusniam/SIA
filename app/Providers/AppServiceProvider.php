<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\CatatanSiswa;
use App\Models\Izin;
use App\Models\Kelas;
use App\Models\Pembayaran;
use App\Models\Pengajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        Paginator::defaultView('pagination');
        Blade::directive('rupiah', fn (string $nilai) => "<?php echo 'Rp '.number_format((int) ($nilai), 0, ',', '.'); ?>");

        $admin = fn (User $u) => $u->role === Role::Admin;
        $wali = fn (User $u, Siswa $s, TahunAjaran $t) => $u->guru && $s->kelasPada($t)?->wali_guru_id === $u->guru->id;

        Gate::define('isi-absensi', fn (User $u, Kelas $k) => $admin($u) || ($k->tahunAjaran->aktif && $k->diajarOleh($u->guru)));
        // Guru hanya mengisi nilai semester berjalan selama rapor belum terbit; selain itu hanya bisa dikoreksi admin.
        Gate::define('isi-nilai', fn (User $u, Pengajaran $p, int $semester) => $admin($u)
            || ($u->guru && $p->guru_id === $u->guru->id && $p->kelas->tahunAjaran->aktif && $p->kelas->tahunAjaran->semester_aktif === $semester && ! $p->kelas->raporTerbit($semester)));
        Gate::define('lihat-rapor', fn (User $u, Siswa $s, TahunAjaran $t, int $semester) => $u->lihatSemua() || $wali($u, $s, $t)
            || ($s->user_id === $u->id && $s->kelasPada($t)?->raporTerbit($semester)));
        Gate::define('lihat-rapor-kelas', fn (User $u, Kelas $k) => $u->lihatSemua() || ($u->guru && $k->wali_guru_id === $u->guru->id));
        Gate::define('terbitkan-rapor', fn (User $u, Kelas $k, int $semester) => $admin($u)
            || ($u->guru && $k->wali_guru_id === $u->guru->id && $k->tahunAjaran->aktif && $k->tahunAjaran->semester_aktif === $semester));
        Gate::define('isi-catatan', fn (User $u, Siswa $s, TahunAjaran $t, int $semester) => $admin($u)
            || ($t->aktif && $t->semester_aktif === $semester && $wali($u, $s, $t) && ! $s->kelasPada($t)->raporTerbit($semester)));
        // Seperti nilai: wali kelas hanya pada semester berjalan selama rapor belum terbit.
        Gate::define('kelola-kokurikuler', fn (User $u, Kelas $k, int $semester) => $admin($u)
            || ($u->guru && $k->wali_guru_id === $u->guru->id && $k->tahunAjaran->aktif && $k->tahunAjaran->semester_aktif === $semester && ! $k->raporTerbit($semester)));
        // Sama dengan isi-absensi: guru yang mengajar kelas itu pada tahun ajaran aktif. Yang mencatat boleh menghapus selama tahun ajarannya aktif.
        Gate::define('catat-siswa', fn (User $u, Kelas $k) => $admin($u) || ($k->tahunAjaran->aktif && $k->diajarOleh($u->guru)));
        Gate::define('hapus-catatan-siswa', fn (User $u, CatatanSiswa $c) => $admin($u) || ($c->dicatat_oleh === $u->id && $c->kelas->tahunAjaran->aktif));
        Gate::define('lihat-izin', fn (User $u, Izin $i) => $u->lihatSemua() || $i->siswa->user_id === $u->id || Gate::forUser($u)->allows('putus-izin', $i));
        Gate::define('putus-izin', fn (User $u, Izin $i) => $admin($u) || (($t = TahunAjaran::aktif()) && $wali($u, $i->siswa, $t)));
        Gate::define('lihat-kuitansi', fn (User $u, Pembayaran $p) => $u->lihatSemua() || $p->tagihan->siswa->user_id === $u->id);
    }
}
