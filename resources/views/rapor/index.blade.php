<x-layout title="Rapor">
    @if (! $kelas)
        <p class="kartu">Belum ada kelas. Untuk guru, rapor hanya tersedia bagi wali kelas.</p>
    @else
        <form class="kartu baris"><x-pilih-kelas :daftar="$daftarKelas" :kelas="$kelas" /> <button class="lunak">Tampilkan</button></form>
        <section class="kartu">
            <h2>Penerbitan rapor {{ $kelas->nama }}</h2>
            <p class="redup">Siswa dan orang tua hanya melihat rapor yang sudah terbit. Selama terbit, guru tidak bisa mengubah nilai dan catatan.</p>
            <div class="gulir"><table>
                <tbody>
                @foreach ([1, 2] as $sem)
                    @php($terbit = $kelas->raporTerbit($sem))
                    <tr><td>Semester {{ $sem }}</td>
                        <td><span class="lencana {{ $terbit ? 'ok' : '' }}">{{ $terbit ? 'Terbit '.$kelas->{"rapor_terbit_$sem"}->translatedFormat('d M Y') : 'Belum terbit' }}</span></td>
                        <td><div class="aksi">
                            @if ($kelas->siswa->isNotEmpty())
                                <a href="{{ route('rapor.kelas', [$kelas, $sem]) }}">Cetak sekelas</a>
                                <a href="{{ route('rapor.leger', [$kelas, $sem]) }}">Leger</a>
                            @endif
                            @can('terbitkan-rapor', [$kelas, $sem])
                                <form method="post" action="{{ route('rapor.terbit', [$kelas, $sem]) }}" data-konfirmasi="{{ $terbit ? "Tarik kembali rapor semester $sem? Orang tua tidak bisa lagi melihatnya." : "Terbitkan rapor semester $sem untuk kelas {$kelas->nama}? Pastikan nilai sudah lengkap." }}">@csrf @method('put') <input type="hidden" name="terbit" value="{{ $terbit ? 0 : 1 }}"><button class="kecil {{ $terbit ? 'merah' : '' }}">{{ $terbit ? 'Tarik kembali' : 'Terbitkan' }}</button></form>
                            @endcan
                        </div></td></tr>
                @endforeach
                </tbody>
            </table></div>
        </section>
        <div class="kartu gulir"><table>
            <thead><tr><th>No</th><th>NIS</th><th>Nama</th><th>Semester 1</th><th>Semester 2</th></tr></thead>
            <tbody>
            @forelse ($kelas->siswa as $s)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $s->nis }}</td><td>{{ $s->nama }}</td>
                    @foreach ([1, 2] as $sem)
                        @php($lengkap = $s->nilai->where('semester', $sem)->whereIn('mapel_id', $mapelIds)->whereNotNull('akhir')->count())
                        <td><a href="{{ route('rapor.show', [$s, $kelas->tahun_ajaran_id, $sem]) }}">Buka</a> <small class="{{ $lengkap < $mapelIds->count() ? 'galat' : 'redup' }}">{{ $lengkap }}/{{ $mapelIds->count() }} mapel lengkap</small></td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="5">Kelas ini belum punya siswa.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    @endif
</x-layout>
