<x-layout title="Laporan Pembayaran">
    <form class="kartu baris">
        <x-input name="dari" label="Dari" type="date" :value="$dari" />
        <x-input name="sampai" label="Sampai" type="date" :value="$sampai" />
        <button class="lunak">Tampilkan</button>
        <button class="lunak" name="ekspor" value="1">Ekspor Excel</button>
    </form>
    <section class="kartu"><dl class="ringkas">
        <div><dt>Tunai</dt><dd>@rupiah($total['tunai'] ?? 0)</dd></div>
        <div><dt>Transfer</dt><dd>@rupiah($total['transfer'] ?? 0)</dd></div>
        <div><dt>Total, tanpa yang dibatalkan</dt><dd>@rupiah($total->sum())</dd></div>
    </dl></section>
    <div class="kartu"><div class="gulir"><table>
        <thead><tr><th>Nomor</th><th>Tanggal</th><th>Siswa</th><th>Tagihan</th><th>Metode</th><th>Petugas</th><th class="angka">Jumlah</th><th></th></tr></thead>
        <tbody>
        @forelse ($pembayaran as $p)
            <tr><td><a href="{{ route('pembayaran.kuitansi', $p) }}">{{ $p->nomor }}</a></td><td>{{ $p->tanggal->translatedFormat('d M Y') }}</td><td>{{ $p->tagihan->siswa->nama }}</td>
                <td><a href="{{ route('tagihan.show', $p->tagihan_id) }}">{{ $p->tagihan->jenis }} {{ $p->tagihan->periode }}</a></td><td>{{ ucfirst($p->metode) }}</td><td>{{ $p->petugas->name }}</td><td class="angka">@rupiah($p->jumlah)</td>
                <td>{{ $p->dibatalkan_at ? 'Dibatalkan' : '' }}</td></tr>
        @empty
            <tr><td colspan="8">Tidak ada pembayaran pada rentang ini.</td></tr>
        @endforelse
        </tbody>
    </table></div>{{ $pembayaran->links() }}</div>
</x-layout>
