<x-layout :title="$siswa->nama">
    @php
        $hariIni = $absensi->first(fn ($a) => $a->tanggal->isToday());
        $belumLunas = $tagihan->filter(fn ($t) => $t->sisa > 0);
        $menunggak = $belumLunas->filter(fn ($t) => $t->jatuh_tempo->lt(today()));
        // Rapor terbit terbaru: kelas diurutkan dari tahun ajaran terbaru, semester 2 lebih baru dari 1.
        $raporBaru = $kelas->flatMap(fn ($k) => collect([2, 1])->filter(fn ($s) => $k->raporTerbit($s))->map(fn ($s) => [$k, $s]))->first();
    @endphp
    @include('dashboard.sapa')
    <section class="kartu"><h2>Ringkasan</h2>
        <dl class="ringkas">
            <div><dt>Kehadiran hari ini</dt><dd>
                @if ($hariIni)
                    <span class="lencana {{ $hariIni->status === 'H' ? 'ok' : 'awas' }}">{{ \App\Models\Absensi::STATUS[$hariIni->status] }}</span>
                @elseif ($libur || ! isset(\App\Models\Jadwal::HARI[today()->dayOfWeekIso]))
                    <span class="lencana">Libur</span>
                @else
                    <span class="lencana">Belum dicatat</span>
                @endif
            </dd></div>
            <div><dt>Tagihan belum lunas</dt><dd>@rupiah($belumLunas->sum('sisa'))</dd>
                @if ($menunggak->isNotEmpty())
                    <dd><span class="lencana awas">{{ $menunggak->count() }} lewat jatuh tempo</span></dd>
                @endif
            </div>
            <div><dt>Rapor terbaru</dt><dd>
                @if ($raporBaru)
                    @php([$k, $s] = $raporBaru)
                    <a href="{{ route('rapor.show', [$siswa, $k->tahunAjaran, $s]) }}">Semester {{ $s }} {{ $k->tahunAjaran->nama }}</a>
                @else
                    <span class="redup">Belum ada yang terbit</span>
                @endif
            </dd></div>
        </dl>
        <p class="redup">NIS {{ $siswa->nis }}{{ $kelas->first()?->tahunAjaran->aktif ? ' · Kelas '.$kelas->first()->nama.', wali kelas '.($kelas->first()->wali?->nama ?? '-') : '' }}</p>
    </section>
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
                            @if ($t->jatuh_tempo->lt(today()))<br><span class="lencana awas">Lewat jatuh tempo</span>@endif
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
