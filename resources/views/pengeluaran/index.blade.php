@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
@php($pilihan = fn (array $daftar) => array_combine($daftar, $daftar))
<x-layout title="Pengeluaran">
    <x-slot:aksi><a class="tombol lunak" href="{{ route('laporan-bos.index') }}">Laporan BOS</a></x-slot:aksi>
    <form class="kartu baris">
        <x-input name="dari" label="Dari" type="date" :value="$dari" />
        <x-input name="sampai" label="Sampai" type="date" :value="$sampai" />
        <x-select name="sumber" label="Sumber dana" :options="$pilihan(\App\Models\Pengeluaran::SUMBER_DANA)" :value="request('sumber')" kosong="Semua" />
        <button class="lunak">Tampilkan</button>
        <button class="lunak" name="ekspor" value="1">Ekspor Excel</button>
    </form>
    <section class="kartu"><h2>Total: @rupiah($perKategori->sum())</h2>
        <dl class="ringkas">
            @foreach ($perKategori as $kategori => $jumlah)
                <div><dt>{{ $kategori }}</dt><dd>@rupiah($jumlah)</dd></div>
            @endforeach
        </dl>
    </section>
    @if ($admin)
        <form class="kartu" method="post" action="{{ route('pengeluaran.store') }}">
            @csrf
            <h2>Catat pengeluaran</h2>
            <div class="grid">
                <x-input name="tanggal" label="Tanggal" type="date" :value="today()->toDateString()" max="{{ today()->toDateString() }}" required />
                <x-select name="kategori" label="Kategori" :options="$pilihan(\App\Models\Pengeluaran::KATEGORI)" />
                <x-select name="sumber_dana" label="Sumber dana" :options="$pilihan(\App\Models\Pengeluaran::SUMBER_DANA)" />
                <div class="komponen-bos"><x-select name="komponen_bos" label="Komponen BOS" :options="$pilihan(\App\Models\Pengeluaran::KOMPONEN_BOS)" kosong="Pilih komponen" /></div>
                <x-select name="metode" label="Dibayar dari" :options="\App\Support\Kas::METODE" />
                <x-input name="uraian" label="Uraian" required maxlength="255" />
                <x-input name="penerima" label="Penerima/toko (opsional)" maxlength="255" />
                <x-input name="jumlah" label="Jumlah (Rp)" type="number" min="1" required />
            </div>
            <p><button>Simpan pengeluaran</button></p>
        </form>
    @endif
    <div class="kartu"><div class="gulir"><table>
        <thead><tr><th>Tanggal</th><th>Uraian</th><th>Kategori</th><th>Sumber</th><th>Petugas</th><th class="angka">Jumlah</th><th></th></tr></thead>
        <tbody>
        @forelse ($pengeluaran as $p)
            <tr><td>{{ $p->tanggal->translatedFormat('d M Y') }}</td><td>{{ $p->uraian }}<br><small class="redup">{{ $p->penerima }}</small></td><td>{{ $p->kategori }}@if ($p->komponen_bos)<br><small class="redup">{{ $p->komponen_bos }}</small>@endif</td><td>{{ $p->sumber_dana }}<br><small class="redup">{{ \App\Support\Kas::TEMPAT[\App\Support\Kas::tempat($p->metode, $p->sumber_dana)] }}</small></td><td>{{ $p->petugas->name }}</td><td class="angka">@rupiah($p->jumlah)</td>
                <td>
                    @if ($p->dibatalkan_at)
                        <span class="lencana awas">Dibatalkan: {{ $p->alasan_batal }}</span>
                    @elseif ($admin)
                        <form class="aksi" method="post" action="{{ route('pengeluaran.batal', $p) }}" data-konfirmasi="Batalkan pengeluaran {{ $p->uraian }}?">@csrf @method('put') <input name="alasan_batal" aria-label="Alasan pembatalan {{ $p->uraian }}" placeholder="Alasan" required maxlength="255" style="width: 9rem"><button class="merah kecil">Batalkan</button></form>
                    @endif
                </td></tr>
        @empty
            <tr><td colspan="7">Tidak ada pengeluaran pada rentang ini.</td></tr>
        @endforelse
        </tbody>
    </table></div>{{ $pengeluaran->links() }}</div>
</x-layout>
