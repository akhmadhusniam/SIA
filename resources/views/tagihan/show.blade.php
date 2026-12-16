@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
<x-layout :title="$tagihan->jenis.' '.$tagihan->periode.', '.$tagihan->siswa->nama">
    <x-slot:aksi><a class="tombol lunak" href="{{ route('tagihan.index') }}">Kembali</a></x-slot:aksi>
    <section class="kartu"><dl class="ringkas">
        <div><dt>Nominal</dt><dd>@rupiah($tagihan->nominal)</dd></div>
        <div><dt>Terbayar</dt><dd>@rupiah($tagihan->terbayar)</dd></div>
        <div><dt>Sisa</dt><dd>@rupiah($tagihan->sisa)</dd></div>
        <div><dt>Jatuh tempo</dt><dd>{{ $tagihan->jatuh_tempo->translatedFormat('d M Y') }}</dd></div>
    </dl></section>
    @if ($admin && $tagihan->sisa > 0)
        <form class="kartu" method="post" action="{{ route('pembayaran.store', $tagihan->id) }}">
            @csrf
            <h2>Catat pembayaran</h2>
            <div class="grid">
                <x-input name="tanggal" label="Tanggal" type="date" :value="today()->toDateString()" max="{{ today()->toDateString() }}" required />
                <x-input name="jumlah" label="Jumlah (Rp)" type="number" min="1" max="{{ $tagihan->sisa }}" :value="$tagihan->sisa" required />
                <x-select name="metode" label="Metode" :options="['tunai' => 'Tunai', 'transfer' => 'Transfer']" />
            </div>
            <p><button>Simpan pembayaran</button></p>
        </form>
    @endif
    <section class="kartu"><h2>Riwayat pembayaran</h2>
        <div class="gulir"><table>
            <thead><tr><th>Nomor</th><th>Tanggal</th><th class="angka">Jumlah</th><th>Metode</th><th>Petugas</th><th></th></tr></thead>
            <tbody>
            @forelse ($tagihan->pembayaran as $p)
                <tr><td><a href="{{ route('pembayaran.kuitansi', $p) }}">{{ $p->nomor }}</a></td><td>{{ $p->tanggal->translatedFormat('d M Y') }}</td><td class="angka">@rupiah($p->jumlah)</td><td>{{ ucfirst($p->metode) }}</td><td>{{ $p->petugas->name }}</td>
                    <td>
                        @if ($p->dibatalkan_at)
                            <span class="lencana awas">Dibatalkan: {{ $p->alasan_batal }}</span>
                        @elseif ($admin)
                            <form class="aksi" method="post" action="{{ route('pembayaran.batal', $p) }}" data-konfirmasi="Batalkan pembayaran {{ $p->nomor }}?">@csrf @method('put') <input name="alasan_batal" aria-label="Alasan pembatalan {{ $p->nomor }}" placeholder="Alasan" required maxlength="255" style="width: 10rem"><button class="merah kecil">Batalkan</button></form>
                        @endif
                    </td></tr>
            @empty
                <tr><td colspan="6">Belum ada pembayaran.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
    @if ($admin)
        <form class="kartu" method="post" action="{{ route('tagihan.update', $tagihan->id) }}">
            @csrf
            @method('put')
            <h2>Ubah tagihan</h2>
            <div class="grid">
                <x-input name="nominal" label="Nominal (Rp)" type="number" min="{{ max(1, $tagihan->terbayar) }}" :value="$tagihan->nominal" required />
                <x-input name="jatuh_tempo" label="Jatuh tempo" type="date" :value="$tagihan->jatuh_tempo->toDateString()" required />
            </div>
            <p><button class="lunak">Simpan perubahan</button></p>
        </form>
        @if ($tagihan->pembayaran->isEmpty())
            <form method="post" action="{{ route('tagihan.destroy', $tagihan->id) }}" data-konfirmasi="Hapus tagihan ini?">@csrf @method('delete') <button class="merah">Hapus tagihan</button></form>
        @endif
    @endif
</x-layout>
