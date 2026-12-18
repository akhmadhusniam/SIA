<x-layout title="Beranda">
    @include('dashboard.sapa')
    @unless ($tahun)
        <div class="pesan gagal">Belum ada tahun ajaran aktif. Aktifkan dulu di menu Tahun Ajaran.</div>
    @endunless

    @if ($kelasBelumAbsen->isNotEmpty() || $guruBelumAbsen || $seringAlpa->isNotEmpty() || $izinMenunggu->isNotEmpty() || $siswaMenunggak || $pendaftarBaru)
        <section class="kartu perhatian"><h2>Perlu perhatian</h2>
            <ul>
                @if ($kelasBelumAbsen->isNotEmpty())
                    <li><x-ikon nama="peringatan" /><span>{{ $kelasBelumAbsen->count() }} kelas belum mengisi absensi hari ini:
                        @foreach ($kelasBelumAbsen as $k)
                            <a href="{{ route('absensi.index', ['kelas_id' => $k->id]) }}">{{ $k->nama }}</a>{{ $loop->last ? '' : ',' }}
                        @endforeach
                    </span></li>
                @endif
                @if ($guruBelumAbsen)
                    <li><x-ikon nama="peringatan" /><span>{{ $guruBelumAbsen }} guru belum dicatat kehadirannya hari ini. <a href="{{ route('absensi-guru.index') }}">Isi absensi guru</a></span></li>
                @endif
                @if ($seringAlpa->isNotEmpty())
                    <li><x-ikon nama="peringatan" /><span>{{ $seringAlpa->count() }} siswa alpa {{ \App\Models\Absensi::BATAS_ALPA }} kali atau lebih dalam {{ \App\Models\Absensi::RENTANG_ALPA }} hari terakhir:
                        @foreach ($seringAlpa->take(10) as $s)
                            <a href="{{ route('siswa.show', $s) }}">{{ $s->nama }}</a> ({{ $s->kelas->first()?->nama }}, {{ $s->alpa }}x){{ $loop->last ? '' : ',' }}
                        @endforeach
                        {{ $seringAlpa->count() > 10 ? 'dan '.($seringAlpa->count() - 10).' lainnya' : '' }}
                    </span></li>
                @endif
                @if ($izinMenunggu->isNotEmpty())
                    <li><x-ikon nama="peringatan" /><span>{{ $izinMenunggu->flatten()->count() }} pengajuan izin dari orang tua menunggu keputusan:
                        @foreach ($izinMenunggu as $daftar)
                            <a href="{{ route('absensi.index', ['kelas_id' => $daftar->first()->id]) }}">{{ $daftar->first()->nama }}</a> ({{ $daftar->count() }}){{ $loop->last ? '' : ',' }}
                        @endforeach
                    </span></li>
                @endif
                @if ($siswaMenunggak)
                    <li><x-ikon nama="peringatan" /><span>{{ $siswaMenunggak }} siswa punya tagihan lewat jatuh tempo, total @rupiah($tunggakan). <a href="{{ route('tagihan.index', ['status' => 'menunggak']) }}">Lihat tunggakan</a></span></li>
                @endif
                @if ($pendaftarBaru)
                    <li><x-ikon nama="peringatan" /><span>{{ $pendaftarBaru->n }} pendaftar PPDB menunggu keputusan. <a href="{{ route('ppdb.index', ['tahun_ajaran_id' => $pendaftarBaru->tahun_ajaran_id, 'status' => 'baru']) }}">Tinjau pendaftar</a></span></li>
                @endif
            </ul>
        </section>
    @elseif ($tahun && ! $libur)
        <section class="kartu perhatian beres"><p><x-ikon nama="beres" /> Tidak ada yang perlu ditindaklanjuti hari ini.</p></section>
    @endif

    @if (auth()->user()->role === \App\Enums\Role::Admin)
        <nav class="pintas" aria-label="Pintasan">
            <a href="{{ route('absensi.index') }}"><x-ikon nama="absensi" /> Isi absensi siswa</a>
            <a href="{{ route('absensi-guru.index') }}"><x-ikon nama="absensi-guru" /> Absensi guru</a>
            <a href="{{ route('tagihan.index', ['status' => 'belum']) }}"><x-ikon nama="pembayaran" /> Catat pembayaran</a>
            <a href="{{ route('siswa.create') }}"><x-ikon nama="siswa" /> Tambah siswa</a>
            <a href="{{ route('surat.create') }}"><x-ikon nama="surat" /> Buat surat</a>
        </nav>
    @endif

    <div class="dua">
        <section class="kartu"><h2>Data sekolah</h2>
            <dl class="ringkas">
                <div><dt><a href="{{ route('siswa.index') }}">Siswa aktif</a></dt><dd>{{ $jumlahSiswa }}</dd></div>
                <div><dt><a href="{{ route('guru.index') }}">Guru aktif</a></dt><dd>{{ $jumlahGuru }}</dd></div>
                <div><dt><a href="{{ route('kelas.index') }}">Kelas</a></dt><dd>{{ $jumlahKelas }}</dd></div>
            </dl>
        </section>
        <section class="kartu"><h2>Absensi siswa hari ini</h2>
            <dl class="ringkas">
                @foreach (\App\Models\Absensi::STATUS as $kode => $label)
                    <div><dt>{{ $label }}</dt><dd>{{ $absensi[$kode] ?? 0 }}</dd></div>
                @endforeach
                <div><dt>Belum dicatat</dt><dd>{{ max(0, $jumlahSiswa - $absensi->sum()) }}</dd></div>
            </dl>
        </section>
    </div>
    <section class="kartu"><h2>Keuangan</h2>
        <dl class="ringkas">
            <div><dt><a href="{{ route('pembayaran.index') }}">Pembayaran siswa bulan ini</a></dt><dd>@rupiah($pemasukan)</dd></div>
            <div><dt><a href="{{ route('pengeluaran.index') }}">Pengeluaran bulan ini</a></dt><dd>@rupiah($pengeluaran)</dd></div>
            @foreach (\App\Support\Kas::TEMPAT as $kode => $label)
                <div><dt><a href="{{ route('kas.index', ['tempat' => $kode]) }}">Saldo {{ Str::lcfirst($label) }}</a></dt><dd>@rupiah($kas[$kode])</dd></div>
            @endforeach
            <div><dt><a href="{{ route('tagihan.index', ['status' => 'menunggak']) }}">Tunggakan lewat jatuh tempo</a></dt><dd>@rupiah($tunggakan)</dd></div>
        </dl>
    </section>
    @include('pengumuman.beranda')
</x-layout>
