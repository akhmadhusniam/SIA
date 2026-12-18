@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
<x-layout :title="'Tabungan '.$siswa->nama">
    <x-slot:aksi><a class="tombol lunak layar" href="{{ route('tabungan.index') }}">Semua tabungan</a> <button class="lunak layar" onclick="print()">Cetak</button></x-slot:aksi>
    <section class="kartu">
        <dl class="ringkas">
            <div><dt>Saldo</dt><dd>@rupiah($saldo)</dd></div>
            <div><dt>NIS</dt><dd>{{ $siswa->nis }}</dd></div>
            <div><dt>Status</dt><dd>{{ \App\Models\Siswa::STATUS[$siswa->status] }}</dd></div>
        </dl>
    </section>
    @if ($admin)
        <form class="kartu layar" method="post" action="{{ route('tabungan.store', $siswa) }}">
            @csrf
            <h2>Catat setoran atau penarikan</h2>
            <div class="grid">
                <x-input name="tanggal" label="Tanggal" type="date" :value="today()->toDateString()" max="{{ today()->toDateString() }}" required />
                <x-select name="jenis" label="Jenis" :options="$siswa->status === 'aktif' ? \App\Models\Tabungan::JENIS : ['tarik' => 'Tarik']" />
                <x-input name="jumlah" label="Jumlah (Rp)" type="number" min="1" required />
                <x-input name="keterangan" label="Keterangan (opsional)" maxlength="255" />
            </div>
            <p><button>Simpan</button></p>
        </form>
    @endif
    <div class="kartu"><div class="gulir"><table>
        <thead><tr><th>Tanggal</th><th>Keterangan</th><th>Petugas</th><th class="angka">Setor</th><th class="angka">Tarik</th><th class="angka">Saldo</th><th class="layar"></th></tr></thead>
        <tbody>
        @forelse ($riwayat as $t)
            <tr><td>{{ $t->tanggal->translatedFormat('d M Y') }}</td><td>{{ $t->keterangan }}</td><td>{{ $t->petugas->name }}</td>
                <td class="angka">@if ($t->jenis === 'setor')@rupiah($t->jumlah)@endif</td><td class="angka">@if ($t->jenis === 'tarik')@rupiah($t->jumlah)@endif</td>
                <td class="angka">@if ($t->saldo !== null)@rupiah($t->saldo)@endif</td>
                <td class="layar">
                    @if ($t->dibatalkan_at)
                        <span class="lencana awas">Dibatalkan: {{ $t->alasan_batal }}</span>
                    @elseif ($admin)
                        <form class="aksi" method="post" action="{{ route('tabungan.batal', $t) }}" data-konfirmasi="Batalkan transaksi ini?">@csrf @method('put') <input name="alasan_batal" aria-label="Alasan pembatalan {{ $t->tanggal->translatedFormat('d M Y') }}" placeholder="Alasan" required maxlength="255" style="width: 9rem"><button class="merah kecil">Batalkan</button></form>
                    @endif
                </td></tr>
        @empty
            <tr><td colspan="7">Belum ada transaksi tabungan.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>
</x-layout>
