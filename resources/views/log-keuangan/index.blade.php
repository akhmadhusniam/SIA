<x-layout title="Log Aktivitas Keuangan">
    <form class="kartu baris">
        <x-input name="bulan" label="Bulan" type="month" :value="$awal->format('Y-m')" placeholder="2026-07" />
        <button class="lunak">Tampilkan</button>
        <button class="lunak" name="ekspor" value="1">Ekspor Excel</button>
    </form>
    <div class="kartu">
        <p class="redup">Siapa mencatat, membatalkan, atau mengubah data keuangan, menurut waktu dikerjakan. Tanggal di uraian adalah tanggal transaksinya.
            Log ini tidak bisa diubah atau dihapus dari aplikasi.</p>
        <div class="gulir"><table>
            <thead><tr><th>Waktu</th><th>Petugas</th><th>Aksi</th><th>Uraian</th><th class="angka">Jumlah</th></tr></thead>
            <tbody>
            @forelse ($log as $l)
                <tr><td>{{ \Illuminate\Support\Carbon::parse($l->waktu)->translatedFormat('d M Y H:i') }}</td><td>{{ $l->petugas }}</td>
                    <td>@if (str_contains($l->aksi, 'batal') || str_contains($l->aksi, 'hapus'))<span class="lencana awas">{{ $l->aksi }}</span>@else{{ $l->aksi }}@endif</td>
                    <td>{{ $l->uraian }}</td><td class="angka">@if ($l->jumlah !== null)@rupiah($l->jumlah)@endif</td></tr>
            @empty
                <tr><td colspan="5">Tidak ada aktivitas keuangan pada bulan ini.</td></tr>
            @endforelse
            </tbody>
        </table></div>{{ $log->links() }}
    </div>
</x-layout>
