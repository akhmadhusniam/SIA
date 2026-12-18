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
    <section class="kartu"><h2>Izin dan sakit</h2>
        @if ($bisaIzin)
            <form method="post" action="{{ route('izin.store') }}" enctype="multipart/form-data">
                @csrf
                <p class="redup">Kabari wali kelas jika ananda tidak bisa masuk. Setelah disetujui, absensinya tercatat Sakit atau Izin.</p>
                <div class="grid">
                    <x-select name="jenis" label="Jenis" :options="\App\Models\Izin::JENIS" />
                    <x-input name="mulai" label="Dari tanggal" type="date" :value="today()->toDateString()" min="{{ today()->subDays(\App\Models\Izin::MUNDUR)->toDateString() }}" required />
                    <x-input name="selesai" label="Sampai tanggal" type="date" :value="today()->toDateString()" required />
                    <x-input name="alasan" label="Alasan" required maxlength="255" placeholder="Demam, sudah ke dokter" />
                    <x-input name="bukti" label="Surat dokter/bukti (opsional)" type="file" accept=".pdf,.jpg,.jpeg,.png" />
                </div>
                <p><button>Kirim ke wali kelas</button></p>
            </form>
        @endif
        @if ($izin->isNotEmpty())
            <div class="gulir"><table>
                <thead><tr><th>Tanggal</th><th>Jenis</th><th>Alasan</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @foreach ($izin as $i)
                    <tr><td>{{ $i->rentang() }}</td><td>{{ \App\Models\Izin::JENIS[$i->jenis] }}</td><td>{{ $i->alasan }}@if ($i->bukti)<br><a href="{{ route('izin.bukti', $i) }}" target="_blank">Lihat bukti</a>@endif</td>
                        <td><span class="lencana {{ ['disetujui' => 'ok', 'ditolak' => 'awas'][$i->status] ?? '' }}">{{ \App\Models\Izin::STATUS[$i->status] }}</span>
                            @if ($i->catatan)<br><small class="redup">{{ $i->pemutus?->name }}: {{ $i->catatan }}</small>@endif</td>
                        <td>@if ($i->status === 'menunggu')
                            <div class="aksi">
                                @if ($kelasAktif && ($wa = $i->tautanWaliKelas($kelasAktif)))
                                    <a class="tombol lunak kecil" href="{{ $wa }}" target="_blank" rel="noopener">Kabari wali kelas via WA</a>
                                @endif
                                <form method="post" action="{{ route('izin.destroy', $i) }}" data-konfirmasi="Batalkan pengajuan ini?">@csrf @method('delete') <button class="merah kecil">Batalkan</button></form>
                            </div>
                        @endif</td></tr>
                @endforeach
                </tbody>
            </table></div>
        @elseif (! $bisaIzin)
            <p class="redup">Belum terdaftar di kelas tahun ajaran aktif.</p>
        @endif
    </section>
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
    @if ($prestasi->isNotEmpty())
        <section class="kartu"><h2>Prestasi</h2>
            <ul>
                @foreach ($prestasi as $p)
                    <li>{{ $p->tanggal->translatedFormat('d F Y') }}: {{ $p->uraian }} (tingkat {{ $p->tingkat }}, kelas {{ $p->kelas->nama }})</li>
                @endforeach
            </ul>
        </section>
    @endif
    @if ($tabungan->isNotEmpty() || $saldoTabungan)
        <section class="kartu"><h2>Tabungan: @rupiah($saldoTabungan)</h2>
            <div class="gulir"><table>
                <thead><tr><th>Tanggal</th><th>Keterangan</th><th class="angka">Setor</th><th class="angka">Tarik</th></tr></thead>
                <tbody>
                @foreach ($tabungan as $t)
                    <tr><td>{{ $t->tanggal->translatedFormat('d M Y') }}</td><td>{{ $t->keterangan }}</td>
                        <td class="angka">@if ($t->jenis === 'setor')@rupiah($t->jumlah)@endif</td><td class="angka">@if ($t->jenis === 'tarik')@rupiah($t->jumlah)@endif</td></tr>
                @endforeach
                </tbody>
            </table></div>
            <p class="redup">10 transaksi terakhir. Rincian lengkap bisa diminta ke tata usaha.</p>
        </section>
    @endif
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
