{{-- $guru: tabel untuk guru menampilkan kelas; untuk siswa menampilkan guru pengajarnya. --}}
@php($sekarang = now()->format('H:i:s'))
<section class="kartu"><h2>{{ $judul }}</h2>
    @if ($libur || ! isset(\App\Models\Jadwal::HARI[today()->dayOfWeekIso]))
        <p class="redup">Hari ini libur{{ $libur ? ": {$libur->keterangan}" : '' }}.</p>
    @elseif ($jadwalHariIni->isEmpty())
        <p class="redup">Tidak ada jadwal hari ini.</p>
    @else
        <div class="gulir"><table>
            <thead><tr><th>Jam</th><th>Mata pelajaran</th><th>{{ $guru ? 'Kelas' : 'Guru' }}</th><th></th>@if ($guru)<th>Jurnal</th>@endif</tr></thead>
            <tbody>
            @foreach ($jadwalHariIni as $j)
                <tr><td>{{ $j->jam() }}</td><td>{{ $j->pengajaran->mapel->nama }}</td>
                    <td>{{ $guru ? $j->pengajaran->kelas->nama : $j->pengajaran->guru->nama }}</td>
                    <td>@if ($j->mulai <= $sekarang && $sekarang < $j->selesai)<span class="lencana ok">Sedang berlangsung</span>@endif</td>
                    @if ($guru)
                        <td>@if ($jurnalHariIni->contains($j->pengajaran_id))<span class="lencana ok">Terisi</span>@else<a href="{{ route('jurnal.index', ['pengajaran_id' => $j->pengajaran_id, 'tanggal' => today()->toDateString()]) }}">Isi jurnal</a>@endif</td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</section>
