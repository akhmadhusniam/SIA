@php($bobot = config('sekolah.bobot'))
@php($boleh = Gate::allows('isi-nilai', [$pengajaran, $semester]))
<x-layout :title="$pengajaran->mapel->nama.' '.$pengajaran->kelas->nama.', semester '.$semester">
    <x-slot:aksi><a class="tombol lunak" href="{{ route('nilai.index', ['kelas_id' => $pengajaran->kelas_id]) }}">Kembali</a></x-slot:aksi>
    <p>{{ $pengajaran->kelas->tahunAjaran->nama }}, guru {{ $pengajaran->guru->nama }}. Nilai akhir = harian {{ $bobot['harian'] }}% + STS {{ $bobot['sts'] }}% + SAS {{ $bobot['sas'] }}%. KKM {{ $pengajaran->mapel->kkm }}.</p>
    @if (! $boleh)
        <p class="pesan">Hanya bisa dilihat. Nilai diisi guru mapel pada semester yang sedang aktif, selama rapor belum terbit.</p>
    @endif
    <form class="kartu" method="post" action="{{ route('nilai.update', [$pengajaran, $semester]) }}">
        @csrf
        @method('put')
        <fieldset @disabled(! $boleh)>
            <div class="gulir"><table>
                <thead><tr><th>No</th><th>Nama</th><th>Harian</th><th>STS</th><th>SAS</th><th class="angka">Akhir</th><th>Capaian kompetensi</th></tr></thead>
                <tbody>
                @forelse ($pengajaran->kelas->siswa as $s)
                    @php($n = $s->nilai->first())
                    <tr><td>{{ $loop->iteration }}</td><td>{{ $s->nama }}</td>
                        @foreach (['harian' => 'Harian', 'sts' => 'STS', 'sas' => 'SAS'] as $kolom => $label)
                            <td><input type="number" min="0" max="100" step="0.01" name="nilai[{{ $s->id }}][{{ $kolom }}]" aria-label="{{ $label }} {{ $s->nama }}" value="{{ old("nilai.{$s->id}.{$kolom}", $n?->$kolom) }}" @error("nilai.{$s->id}.{$kolom}") aria-invalid="true" @enderror></td>
                        @endforeach
                        <td class="angka"><strong>{{ $n?->akhir ?? '-' }}</strong></td>
                        <td><textarea rows="2" maxlength="500" name="nilai[{{ $s->id }}][capaian]" aria-label="Capaian {{ $s->nama }}">{{ old("nilai.{$s->id}.capaian", $n?->capaian) }}</textarea></td></tr>
                @empty
                    <tr><td colspan="7">Kelas ini belum punya siswa.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            @if ($boleh && $pengajaran->kelas->siswa->isNotEmpty())
                <p><button>Simpan nilai</button></p>
            @endif
        </fieldset>
    </form>
</x-layout>
