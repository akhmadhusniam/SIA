<x-layout :title="$siswa->nama">
    <p>NIS {{ $siswa->nis }}</p>
    @include('dashboard.jadwal-hari-ini', ['judul' => 'Jadwal hari ini', 'guru' => false])
    @include('pengumuman.beranda')
    <section class="kartu"><h2>Rapor</h2>
        <div class="gulir"><table>
            <thead><tr><th>Tahun ajaran</th><th>Kelas</th><th>Wali kelas</th><th>Rapor</th></tr></thead>
            <tbody>
            @forelse ($kelas as $k)
                <tr><td>{{ $k->tahunAjaran->nama }}</td><td>{{ $k->nama }}</td><td>{{ $k->wali?->nama ?? '-' }}</td>
                    <td><div class="aksi">
                        @foreach ([1, 2] as $s)
                            @if ($k->raporTerbit($s))
                                <a href="{{ route('rapor.show', [$siswa, $k->tahunAjaran, $s]) }}">Semester {{ $s }}</a>
                            @else
                                <span class="redup">Semester {{ $s }} belum terbit</span>
                            @endif
                        @endforeach
                    </div></td></tr>
            @empty
                <tr><td colspan="4">Belum terdaftar di kelas.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
    <section class="kartu"><h2>Absensi {{ $tahun?->nama }}</h2>
        <dl class="ringkas">
            @foreach (\App\Models\Absensi::STATUS as $kode => $label)
                <div><dt>{{ $label }}</dt><dd>{{ $absensi->where('status', $kode)->count() }}</dd></div>
            @endforeach
        </dl>
        <ul>
            @foreach ($absensi->where('status', '!=', 'H') as $a)
                <li>{{ $a->tanggal->translatedFormat('d F Y') }}: {{ \App\Models\Absensi::STATUS[$a->status] }}{{ $a->keterangan ? " ({$a->keterangan})" : '' }}</li>
            @endforeach
        </ul>
    </section>
    <section class="kartu"><h2>Tagihan</h2>
        <div class="gulir"><table>
            <thead><tr><th>Tagihan</th><th>Jatuh tempo</th><th class="angka">Nominal</th><th class="angka">Sisa</th><th>Kuitansi</th></tr></thead>
            <tbody>
            @forelse ($tagihan as $t)
                <tr><td>{{ $t->jenis }} {{ $t->periode }}</td><td>{{ $t->jatuh_tempo->translatedFormat('d M Y') }}</td><td class="angka">@rupiah($t->nominal)</td>
                    <td class="angka">
                        @if ($t->sisa > 0)
                            @rupiah($t->sisa)
                        @else
                            <span class="lencana ok">Lunas</span>
                        @endif
                    </td>
                    <td><div class="aksi">
                        @foreach ($t->pembayaran as $p)
                            <a href="{{ route('pembayaran.kuitansi', $p) }}">{{ $p->tanggal->format('d/m/Y') }}</a>
                        @endforeach
                    </div></td></tr>
            @empty
                <tr><td colspan="5">Belum ada tagihan.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
</x-layout>
