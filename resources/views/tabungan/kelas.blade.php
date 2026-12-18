<x-layout :title="'Setoran Tabungan Kelas '.$kelas->nama">
    <x-slot:aksi><a class="tombol lunak" href="{{ route('tabungan.index', ['kelas_id' => $kelas->id]) }}">Kembali</a></x-slot:aksi>
    <form class="kartu baris">
        <x-input name="tanggal" label="Tanggal" type="date" :value="$tanggal" max="{{ today()->toDateString() }}" />
        <button class="lunak">Ganti tanggal</button>
    </form>
    <form class="kartu" method="post" action="{{ route('tabungan.kelas', $kelas) }}">
        @csrf
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
        <h2>{{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}</h2>
        @if ($sudahAda)
            <p class="pesan gagal">Sudah ada {{ $sudahAda }} setoran dari kelas ini pada tanggal tersebut. Pastikan tidak tercatat dua kali.</p>
        @endif
        <p class="redup">Isi jumlah setoran tiap siswa; kosongkan yang tidak menabung.</p>
        <x-input name="keterangan" label="Keterangan (opsional)" maxlength="255" placeholder="Setoran mingguan" />
        <div class="gulir"><table>
            <thead><tr><th>No</th><th>Nama</th><th class="angka">Saldo sekarang</th><th>Setoran (Rp)</th></tr></thead>
            <tbody>
            @forelse ($siswa as $s)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $s->nama }}</td><td class="angka">@rupiah($s->saldo)</td>
                    <td><input name="jumlah[{{ $s->id }}]" type="number" min="1" aria-label="Setoran {{ $s->nama }}" value="{{ old("jumlah.{$s->id}") }}" style="width: 9rem"></td></tr>
            @empty
                <tr><td colspan="4">Kelas ini belum punya siswa aktif.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        @if ($siswa->isNotEmpty())
            <p><button>Simpan setoran</button></p>
        @endif
    </form>
</x-layout>
