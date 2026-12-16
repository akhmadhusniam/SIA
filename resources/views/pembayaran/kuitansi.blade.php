<x-cetak :title="'Kuitansi '.$pembayaran->nomor">
    @if ($pembayaran->dibatalkan_at)
        <div class="batal">DIBATALKAN</div>
    @endif
    <h2>KUITANSI PEMBAYARAN</h2>
    <table class="identitas">
        <tr><td>Nomor</td><td>: {{ $pembayaran->nomor }}</td></tr>
        <tr><td>Tanggal</td><td>: {{ $pembayaran->tanggal->translatedFormat('d F Y') }}</td></tr>
        <tr><td>Diterima dari</td><td>: {{ $pembayaran->tagihan->siswa->nama }} (NIS {{ $pembayaran->tagihan->siswa->nis }})</td></tr>
        <tr><td>Untuk pembayaran</td><td>: {{ $pembayaran->tagihan->jenis }} periode {{ $pembayaran->tagihan->periode }}</td></tr>
        <tr><td>Metode</td><td>: {{ ucfirst($pembayaran->metode) }}</td></tr>
        <tr><td>Jumlah</td><td>: <strong>@rupiah($pembayaran->jumlah)</strong></td></tr>
    </table>
    <div class="ttd"><div></div><div>{{ config('sekolah.kota') }}, {{ $pembayaran->tanggal->translatedFormat('d F Y') }}<br>Petugas<div class="ruang"></div>{{ $pembayaran->petugas->name }}</div></div>
</x-cetak>
