<x-layout title="Hasil pencarian">
    <p class="sapa">Kata kunci <strong>{{ $q }}</strong>: {{ $siswa->count() }} siswa dan {{ $guru->count() }} guru{{ $siswa->count() === $batas || $guru->count() === $batas ? " (paling banyak {$batas} masing-masing; perjelas kata kuncinya)" : '' }}.</p>
    @if ($siswa->isEmpty() && $guru->isEmpty())
        <p class="kartu">Tidak ada siswa atau guru dengan nama, NIS, atau NIP itu.</p>
    @endif
    @if ($siswa->isNotEmpty())
        <section class="kartu"><h2>Siswa</h2>
            <div class="gulir"><table>
                <thead><tr><th>NIS</th><th>Nama</th><th>Kelas</th><th>Wali</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($siswa as $s)
                    <tr><td>{{ $s->nis }}</td><td><a href="{{ route('siswa.show', $s) }}">{{ $s->nama }}</a></td><td>{{ $s->kelas->first()?->nama ?? '-' }}</td>
                        <td>{{ $s->nama_wali }}</td><td><span class="lencana {{ $s->status === 'aktif' ? 'ok' : '' }}">{{ \App\Models\Siswa::STATUS[$s->status] }}</span></td></tr>
                @endforeach
                </tbody>
            </table></div>
        </section>
    @endif
    @if ($guru->isNotEmpty())
        <section class="kartu"><h2>Guru</h2>
            <div class="gulir"><table>
                <thead><tr><th>NIP</th><th>Nama</th><th>Telepon</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($guru as $g)
                    <tr><td>{{ $g->nip ?? '-' }}</td><td><a href="{{ route('guru.show', $g) }}">{{ $g->nama }}</a></td><td>{{ $g->telepon ?? '-' }}</td>
                        <td><span class="lencana {{ $g->aktif ? 'ok' : '' }}">{{ $g->aktif ? 'Aktif' : 'Nonaktif' }}</span></td></tr>
                @endforeach
                </tbody>
            </table></div>
        </section>
    @endif
</x-layout>
