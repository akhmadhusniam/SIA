<x-layout :title="'Leger '.$kelas->nama.' semester '.$semester">
    <x-slot:aksi><button class="lunak layar" onclick="print()">Cetak</button></x-slot:aksi>
    <form class="kartu baris layar">
        <button class="lunak" name="ekspor" value="1">Ekspor Excel</button>
        <a class="tombol lunak" href="{{ route('rapor.index', ['kelas_id' => $kelas->id]) }}">Kembali ke Rapor</a>
    </form>
    <div class="kartu"><h2>{{ $kelas->nama }}, {{ $kelas->tahunAjaran->nama }}, wali kelas {{ $kelas->wali?->nama ?? '-' }}</h2>
        <div class="gulir"><table>
            <thead><tr><th>No</th><th>NIS</th><th>Nama</th>
                @foreach ($mapel as $m)
                    <th class="angka" title="{{ $m->nama }}">{{ $m->kode }}</th>
                @endforeach
                <th class="angka">Jumlah</th><th class="angka">Rata-rata</th><th class="angka">S</th><th class="angka">I</th><th class="angka">A</th></tr></thead>
            <tbody>
            @foreach ($baris as $b)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $b['nis'] }}</td><td>{{ $b['nama'] }}</td>
                    @foreach ($mapel as $m)
                        @php($n = $b['nilai'][$m->id])
                        <td class="angka {{ $n !== null && $n < $m->kkm ? 'galat' : '' }}">{{ $n ?? '-' }}</td>
                    @endforeach
                    <td class="angka">{{ $b['jumlah'] }}</td><td class="angka">{{ $b['rata'] ?? '-' }}</td>
                    <td class="angka">{{ $b['S'] }}</td><td class="angka">{{ $b['I'] }}</td><td class="angka">{{ $b['A'] }}</td></tr>
            @endforeach
            </tbody>
            <tfoot><tr><th colspan="3">Rata-rata kelas</th>
                @foreach ($mapel as $m)
                    @php($rata = $baris->pluck("nilai.{$m->id}")->filter(fn ($n) => $n !== null)->avg())
                    <th class="angka">{{ $rata === null ? '-' : round($rata, 1) }}</th>
                @endforeach
                <th colspan="5"></th></tr></tfoot>
        </table></div>
        <p class="redup">Nilai merah di bawah KKM; "-" berarti komponen nilai belum lengkap. Rata-rata hanya dari mapel yang nilainya lengkap.</p>
    </div>
</x-layout>
