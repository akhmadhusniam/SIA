<x-layout title="Rekap Absensi">
    @if (! $kelas)
        <p class="kartu">Belum ada kelas yang bisa ditampilkan.</p>
    @else
        <form class="kartu baris">
            <x-pilih-kelas :daftar="$daftarKelas" :kelas="$kelas" />
            <x-input name="bulan" label="Bulan" type="month" :value="$awal->format('Y-m')" placeholder="2026-07" />
            <button class="lunak">Tampilkan</button>
            <button class="lunak" name="ekspor" value="1">Ekspor Excel</button>
            <button class="lunak" name="cetak" value="1" formtarget="_blank">Cetak daftar hadir</button>
        </form>
        <div class="kartu"><h2>{{ $kelas->nama }}, {{ $awal->translatedFormat('F Y') }}</h2>
            @include('absensi.hari-efektif', ['rute' => fn ($t) => route('absensi.index', ['kelas_id' => $kelas->id, 'tanggal' => $t])])
            <div class="gulir"><table>
                <thead><tr><th>No</th><th>Nama</th>
                    @foreach (\App\Models\Absensi::STATUS as $label)
                        <th class="angka">{{ $label }}</th>
                    @endforeach
                    <th class="angka">Kehadiran</th></tr></thead>
                <tbody>
                @foreach ($kelas->siswa as $s)
                    @php($n = $s->absensi->countBy('status'))
                    <tr><td>{{ $loop->iteration }}</td><td>{{ $s->nama }}</td>
                        @foreach (\App\Models\Absensi::STATUS as $kode => $label)
                            <td class="angka">{{ $n[$kode] ?? 0 }}</td>
                        @endforeach
                        <td class="angka">{{ $n->sum() ? round(($n['H'] ?? 0) / $n->sum() * 100).'%' : '-' }}</td></tr>
                @endforeach
                </tbody>
            </table></div>
        </div>
    @endif
</x-layout>
