<x-layout title="Beranda">
    @include('dashboard.sapa')
    @unless ($tahun)
        <div class="pesan gagal">Belum ada tahun ajaran aktif.</div>
    @endunless
    @include('dashboard.jadwal-hari-ini', ['judul' => 'Jadwal mengajar hari ini', 'guru' => true])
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
