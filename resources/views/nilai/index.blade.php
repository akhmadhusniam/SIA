<x-layout title="Nilai">
    @if (! $kelas)
        <p class="kartu">Belum ada kelas yang bisa ditampilkan.</p>
    @else
        <form class="kartu baris"><x-pilih-kelas :daftar="$daftarKelas" :kelas="$kelas" /> <button class="lunak">Tampilkan</button></form>
        <div class="kartu gulir"><table>
            <thead><tr><th>Mata pelajaran</th><th>Guru</th><th>Nilai</th></tr></thead>
            <tbody>
            @forelse ($pengajaran as $p)
                <tr><td>{{ $p->mapel->nama }}</td><td>{{ $p->guru->nama }}</td><td><div class="aksi">
                    @foreach ([1, 2] as $s)
                        <a href="{{ route('nilai.edit', [$p, $s]) }}">Semester {{ $s }}</a>
                    @endforeach
                </div></td></tr>
            @empty
                <tr><td colspan="3">Tidak ada mata pelajaran di kelas ini untuk Anda.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    @endif
</x-layout>
