@php($kelas = $kegiatan->kelas)
<x-layout :title="$kegiatan->judul">
    <p>{{ $kelas->nama }}, {{ $kelas->tahunAjaran->nama }}, semester {{ $kegiatan->semester }}. <a href="{{ route('kokurikuler.index', ['kelas_id' => $kelas->id]) }}">Kembali ke daftar</a></p>
    @if ($bisaUbah)
        <form class="kartu" method="post" action="{{ route('kokurikuler.update', $kegiatan) }}">
            @csrf
            @method('put')
            <h2>Kegiatan</h2>
            @include('kokurikuler.isian', ['semester' => $kegiatan->semester])
            <p class="aksi"><button>Simpan kegiatan</button></p>
        </form>
    @else
        <section class="kartu"><h2>Kegiatan</h2><p class="baris-baru">{{ $kegiatan->deskripsi }}</p></section>
    @endif

    <form class="kartu" method="post" action="{{ route('kokurikuler.nilai', $kegiatan) }}">
        @csrf
        @method('put')
        <h2>Penilaian</h2>
        <p class="redup">
            @foreach (\App\Models\Kokurikuler::PREDIKAT as $kode => $label)
                {{ $kode }}: {{ $label }}{{ $loop->last ? '.' : ',' }}
            @endforeach
            @unless ($bisaUbah)
                Penilaian terkunci: hanya wali kelas pada semester berjalan selama rapor belum terbit, atau admin.
            @endunless
        </p>
        <div class="gulir"><table>
            <thead><tr><th>Nama</th>
                @foreach ($kegiatan->dimensi as $d)
                    <th>{{ \App\Models\Kokurikuler::DIMENSI[$d] }}</th>
                @endforeach
                <th>Catatan</th></tr></thead>
            <tbody>
            @forelse ($kelas->siswa as $s)
                @php($n = $nilai->get($s->id))
                <tr><td>{{ $s->nama }}</td>
                    @foreach ($kegiatan->dimensi as $d)
                        <td>
                            @if ($bisaUbah)
                                <select name="nilai[{{ $s->id }}][capaian][{{ $d }}]" aria-label="{{ \App\Models\Kokurikuler::DIMENSI[$d] }} {{ $s->nama }}">
                                    <option value="">-</option>
                                    @foreach (\App\Models\Kokurikuler::PREDIKAT as $kode => $label)
                                        <option value="{{ $kode }}" @selected(old("nilai.{$s->id}.capaian.{$d}", $n?->capaian[$d] ?? null) === $kode)>{{ $kode }}</option>
                                    @endforeach
                                </select>
                            @else
                                {{ $n?->capaian[$d] ?? '-' }}
                            @endif
                        </td>
                    @endforeach
                    <td>
                        @if ($bisaUbah)
                            <textarea name="nilai[{{ $s->id }}][catatan]" rows="2" maxlength="500" aria-label="Catatan {{ $s->nama }}">{{ old("nilai.{$s->id}.catatan", $n?->catatan) }}</textarea>
                        @else
                            {{ $n?->catatan ?? '-' }}
                        @endif
                    </td></tr>
            @empty
                <tr><td colspan="{{ count($kegiatan->dimensi) + 2 }}">Kelas ini belum punya siswa.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        @if ($bisaUbah && $kelas->siswa->isNotEmpty())
            <p><button>Simpan penilaian</button></p>
        @endif
    </form>
    @if ($bisaUbah)
        <form method="post" action="{{ route('kokurikuler.destroy', $kegiatan) }}" data-konfirmasi="Hapus kegiatan {{ $kegiatan->judul }} beserta semua penilaiannya?">
            @csrf @method('delete') <button class="merah">Hapus kegiatan</button>
        </form>
    @endif
</x-layout>
