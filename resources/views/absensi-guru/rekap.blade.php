<x-layout title="Rekap Absensi Guru">
    <x-slot:aksi><a class="tombol lunak" href="{{ route('absensi-guru.index') }}">Absensi harian</a></x-slot:aksi>
    <form class="kartu baris">
        <x-input name="bulan" label="Bulan" type="month" :value="$awal->format('Y-m')" placeholder="2026-07" />
        <button class="lunak">Tampilkan</button>
        <button class="lunak" name="ekspor" value="1">Ekspor Excel</button>
    </form>
    <div class="kartu"><h2>{{ $awal->translatedFormat('F Y') }}</h2>
        @include('absensi.hari-efektif', ['rute' => fn ($t) => route('absensi-guru.index', ['tanggal' => $t])])
        <div class="gulir"><table>
            <thead><tr><th>No</th><th>Nama</th>
                @foreach (\App\Models\AbsensiGuru::STATUS as $label)
                    <th class="angka">{{ $label }}</th>
                @endforeach
            </tr></thead>
            <tbody>
            @foreach ($guru as $g)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $g->nama }}</td>
                    @foreach (\App\Models\AbsensiGuru::STATUS as $kode => $label)
                        <td class="angka">{{ $g->absensi->where('status', $kode)->count() }}</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </div>
</x-layout>
