@props(['title'])
@php
    $user = auth()->user();
    $r = \App\Enums\Role::class;
    $staf = [$r::Admin, $r::Kepsek];
    // Rute => [label, peran yang melihatnya]. Hak akses sebenarnya dijaga di routes/web.php.
    $menu = collect([
        '' => ['dashboard' => ['Beranda', $r::cases()]],
        'Data' => ['siswa.index' => ['Siswa', $staf], 'guru.index' => ['Guru', $staf], 'kelas.index' => ['Kelas', $staf], 'mapel.index' => ['Mata Pelajaran', [$r::Admin]], 'tahun-ajaran.index' => ['Tahun Ajaran', [$r::Admin]]],
        'Akademik' => ['jadwal.index' => ['Jadwal', $r::cases()], 'absensi.index' => ['Absensi Siswa', [...$staf, $r::Guru]], 'nilai.index' => ['Nilai', [...$staf, $r::Guru]], 'rapor.index' => ['Rapor', [...$staf, $r::Guru]], 'kokurikuler.index' => ['Kokurikuler', [...$staf, $r::Guru]]],
        'Keuangan' => ['tagihan.index' => ['Tagihan', $staf], 'pembayaran.index' => ['Pembayaran', $staf], 'pengeluaran.index' => ['Pengeluaran', $staf], 'kas.index' => ['Buku Kas', $staf]],
        'Tata usaha' => ['absensi-guru.index' => ['Absensi Guru', $staf], 'ppdb.index' => ['PPDB', $staf], 'pengumuman.index' => ['Pengumuman', [$r::Admin]], 'surat.index' => ['Surat', $staf], 'inventaris.index' => ['Inventaris', $staf], 'akun.index' => ['Akun Staf', [$r::Admin]], 'pengaturan.index' => ['Pengaturan', [$r::Admin]]],
    ])->map(fn ($isi) => collect($isi)->filter(fn ($m) => in_array($user->role, $m[1], true))->map(fn ($m) => $m[0]))->filter->isNotEmpty();
    $bagian = Str::before(Route::currentRouteName(), '.');
@endphp
<!DOCTYPE html>
<html lang="id">
<head><x-kepala :title="$title" /></head>
<body>
<div class="kerangka">
    <div class="samping">
        <strong>{{ config('app.name') }} <small>{{ config('sekolah.nama') }}</small></strong>
        <nav aria-label="Menu utama">
            @foreach ($menu as $kelompok => $isi)
                @if ($kelompok)
                    <span>{{ $kelompok }}</span>
                @endif
                @foreach ($isi as $rute => $label)
                    <a href="{{ route($rute) }}" @if ($bagian === Str::before($rute, '.')) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            @endforeach
        </nav>
    </div>
    <div class="isi">
        <div class="atas">
            <span>{{ $user->name }} ({{ $user->role->label() }})</span>
            <a href="{{ route('password.edit') }}">Ganti password</a>
            <form method="post" action="{{ route('logout') }}">@csrf <button class="lunak kecil">Keluar</button></form>
        </div>
        <main>
            <div class="judul"><h1>{{ $title }}</h1><div class="aksi">{{ $aksi ?? '' }}</div></div>
            @if (session('sukses'))
                <div class="pesan" role="status">{{ session('sukses') }}</div>
            @endif
            @if (session('gagal'))
                <div class="pesan gagal" role="alert">{{ session('gagal') }}</div>
            @endif
            @if ($errors->any())
                <div class="pesan gagal" role="alert">Data belum tersimpan:
                    <ul>@foreach (array_unique($errors->all()) as $pesan) <li>{{ $pesan }}</li> @endforeach</ul>
                </div>
            @endif
            @if (session('akunBaru'))
                <div class="kartu">
                    <h2>Akun baru: catat atau cetak sekarang</h2>
                    <p>Password ini hanya tampil sekali. Pemilik akun diminta menggantinya saat pertama masuk.</p>
                    <div class="gulir"><table>
                        <thead><tr><th>Nama</th><th>Username</th><th>Password</th></tr></thead>
                        <tbody>
                        @foreach (session('akunBaru') as [$nama, $username, $password])
                            <tr><td>{{ $nama }}</td><td>{{ $username }}</td><td><code>{{ $password }}</code></td></tr>
                        @endforeach
                        </tbody>
                    </table></div>
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
