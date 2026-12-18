<x-layout title="Beranda">
    @include('dashboard.sapa')
    @unless ($tahun)
        <div class="pesan gagal">Belum ada tahun ajaran aktif.</div>
    @endunless
    @include('dashboard.jadwal-hari-ini', ['judul' => 'Jadwal mengajar hari ini', 'guru' => true])
    @if ($izinMenunggu->isNotEmpty())
        <section class="kartu perhatian"><h2>Pengajuan izin dari orang tua</h2>
            <ul>
                @foreach ($izinMenunggu as $i)
                    @php($k = $i->siswa->kelas->first())
                    <li><span>{{ $i->siswa->nama }} ({{ $k->nama }}): {{ \App\Models\Izin::JENIS[$i->jenis] }}, {{ $i->rentang() }}. {{ $i->alasan }}</span>
                        <a class="tombol lunak kecil" href="{{ route('absensi.index', ['kelas_id' => $k->id, 'tanggal' => $i->mulai->min(today())->toDateString()]) }}">Putuskan</a></li>
                @endforeach
            </ul>
        </section>
    @endif
    @if ($seringAlpa->isNotEmpty())
        <section class="kartu perhatian"><h2>Siswa perwalian yang sering alpa</h2>
            <p class="redup">Alpa {{ \App\Models\Absensi::BATAS_ALPA }} kali atau lebih dalam {{ \App\Models\Absensi::RENTANG_ALPA }} hari terakhir. Sebaiknya orang tua/wali dihubungi.</p>
            <div class="gulir"><table>
                <thead><tr><th>Nama</th><th>Kelas</th><th class="angka">Alpa</th><th>Terakhir</th><th></th></tr></thead>
                <tbody>
                @foreach ($seringAlpa as $s)
                    @php($k = $s->kelas->first())
                    <tr><td>{{ $s->nama }}</td><td>{{ $k->nama }}</td><td class="angka">{{ $s->alpa }} hari</td>
                        <td>{{ \Illuminate\Support\Carbon::parse($s->alpa_terakhir)->translatedFormat('d M Y') }}</td>
                        <td>@if ($wa = \App\Models\Absensi::tautanSeringAlpa($s, $k))<a class="tombol lunak kecil" href="{{ $wa }}" target="_blank" rel="noopener">Hubungi wali via WA</a>@else<span class="redup">Telepon wali belum ada</span>@endif</td></tr>
                @endforeach
                </tbody>
            </table></div>
        </section>
    @endif
    @include('pengumuman.beranda')
    <section class="kartu"><h2>Kelas saya</h2>
        <div class="gulir"><table>
            <thead><tr><th>Kelas</th><th>Siswa</th><th>Peran</th><th>Absensi hari ini</th><th></th></tr></thead>
            <tbody>
            @forelse ($kelas as $k)
                <tr><td>{{ $k->nama }}</td><td>{{ $k->siswa_count }}</td><td>{{ $k->wali_guru_id === auth()->user()->guru->id ? 'Wali kelas' : 'Guru mapel' }}</td>
                    <td>@if ($k->sudah_absen)<span class="lencana ok">Sudah diisi</span>@elseif ($libur || today()->isSunday())<span class="lencana">Libur</span>@else<span class="lencana awas">Belum diisi</span>@endif</td>
                    <td><a href="{{ route('absensi.index', ['kelas_id' => $k->id]) }}">Isi absensi</a></td></tr>
            @empty
                <tr><td colspan="5">Anda belum ditugaskan di kelas mana pun. Hubungi tata usaha.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
    <section class="kartu"><h2>Mata pelajaran yang diajar</h2>
        <div class="gulir"><table>
            <thead><tr><th>Kelas</th><th>Mata pelajaran</th><th></th></tr></thead>
            <tbody>
            @foreach ($pengajaran as $p)
                <tr><td>{{ $p->kelas->nama }}</td><td>{{ $p->mapel->nama }}</td><td><a href="{{ route('nilai.edit', [$p, $tahun->semester_aktif]) }}">Isi nilai</a></td></tr>
            @endforeach
            </tbody>
        </table></div>
    </section>
</x-layout>
