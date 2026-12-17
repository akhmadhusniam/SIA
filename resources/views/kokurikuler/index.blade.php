<x-layout title="Kokurikuler">
    @if (! $kelas)
        <p class="kartu">Belum ada kelas. Untuk guru, kokurikuler hanya tersedia bagi wali kelas.</p>
    @else
        <form class="kartu baris"><x-pilih-kelas :daftar="$daftarKelas" :kelas="$kelas" /> <button class="lunak">Tampilkan</button></form>
        <div class="kartu gulir"><table>
            <thead><tr><th>Semester</th><th>Kegiatan</th><th>Dimensi</th><th>Dinilai</th><th></th></tr></thead>
            <tbody>
            @forelse ($kegiatan as $k)
                <tr><td>{{ $k->semester }}</td><td>{{ $k->judul }}</td>
                    <td>{{ collect($k->dimensi)->map(fn ($d) => \App\Models\Kokurikuler::DIMENSI[$d])->implode(', ') }}</td>
                    <td>{{ $k->nilai_count }} siswa</td><td><a href="{{ route('kokurikuler.show', $k) }}">Buka</a></td></tr>
            @empty
                <tr><td colspan="5">Belum ada kegiatan kokurikuler untuk {{ $kelas->nama }}.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        @php($semester = $kelas->tahunAjaran->semester_aktif)
        @can('kelola-kokurikuler', [$kelas, $semester])
            <form class="kartu" method="post" action="{{ route('kokurikuler.store') }}">
                @csrf
                <h2>Tambah kegiatan</h2>
                <input type="hidden" name="kelas_id" value="{{ $kelas->id }}">
                @include('kokurikuler.isian', ['kegiatan' => null, 'semester' => $semester])
                <p><button>Simpan kegiatan</button></p>
            </form>
        @endcan
    @endif
</x-layout>
