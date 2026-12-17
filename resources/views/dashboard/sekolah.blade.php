<x-layout title="Beranda">
    @if ($tahun)
        <p>Tahun ajaran {{ $tahun->nama }}, semester {{ $tahun->semester_aktif }}</p>
    @else
        <div class="pesan gagal">Belum ada tahun ajaran aktif. Aktifkan dulu di menu Tahun Ajaran.</div>
    @endif
    @include('pengumuman.beranda')
    <section class="kartu"><h2>Data sekolah</h2>
        <dl class="ringkas">
            <div><dt>Siswa aktif</dt><dd>{{ $jumlahSiswa }}</dd></div>
            <div><dt>Guru aktif</dt><dd>{{ $jumlahGuru }}</dd></div>
            <div><dt>Kelas</dt><dd>{{ $jumlahKelas }}</dd></div>
        </dl>
    </section>
    <section class="kartu"><h2>Absensi hari ini</h2>
        <dl class="ringkas">
            @foreach (\App\Models\Absensi::STATUS as $kode => $label)
                <div><dt>{{ $label }}</dt><dd>{{ $absensi[$kode] ?? 0 }}</dd></div>
            @endforeach
            <div><dt>Belum dicatat</dt><dd>{{ max(0, $jumlahSiswa - $absensi->sum()) }}</dd></div>
        </dl>
    </section>
    <section class="kartu"><h2>Keuangan</h2>
        <dl class="ringkas">
            <div><dt>Pembayaran siswa bulan ini</dt><dd>@rupiah($pemasukan)</dd></div>
            <div><dt>Pengeluaran bulan ini</dt><dd>@rupiah($pengeluaran)</dd></div>
            @foreach (\App\Support\Kas::TEMPAT as $kode => $label)
                <div><dt><a href="{{ route('kas.index', ['tempat' => $kode]) }}">Saldo {{ Str::lcfirst($label) }}</a></dt><dd>@rupiah($kas[$kode])</dd></div>
            @endforeach
            <div><dt>Tunggakan lewat jatuh tempo</dt><dd>@rupiah($tunggakan)</dd></div>
        </dl>
        <p><a href="{{ route('tagihan.index', ['status' => 'menunggak']) }}">Lihat daftar tunggakan</a></p>
    </section>
</x-layout>
