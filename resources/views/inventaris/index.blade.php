@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
<x-layout title="Inventaris">
    <x-slot:aksi>
        @if ($admin)
            <a class="tombol" href="{{ route('inventaris.create') }}">Tambah barang</a>
        @endif
    </x-slot:aksi>
    <form class="kartu baris">
        <x-input name="q" label="Cari kode, nama, atau lokasi" type="search" :value="request('q')" />
        <x-select name="kondisi" label="Kondisi" :options="['rusak' => 'Ada yang rusak']" :value="request('kondisi')" kosong="Semua" />
        <button class="lunak">Tampilkan</button>
        <button class="lunak" name="ekspor" value="1">Ekspor Excel</button>
    </form>
    <div class="kartu"><div class="gulir"><table>
        <thead><tr><th>Kode</th><th>Nama barang</th><th>Lokasi</th><th class="angka">Baik</th><th class="angka">Rusak ringan</th><th class="angka">Rusak berat</th><th>Perolehan</th><th></th></tr></thead>
        <tbody>
        @forelse ($daftar as $b)
            <tr><td>{{ $b->kode }}</td><td>{{ $b->nama }}</td><td>{{ $b->lokasi }}</td><td class="angka">{{ $b->baik }}</td><td class="angka">{{ $b->rusak_ringan }}</td><td class="angka">{{ $b->rusak_berat }}</td>
                <td>{{ collect([$b->sumber_dana, $b->tahun_perolehan])->filter()->implode(', ') ?: '-' }}</td>
                <td>
                    @if ($admin)
                        <div class="aksi"><a href="{{ route('inventaris.edit', $b) }}">Ubah</a>
                            <form method="post" action="{{ route('inventaris.destroy', $b) }}" data-konfirmasi="Hapus {{ $b->nama }} ({{ $b->kode }})?">@csrf @method('delete') <button class="merah kecil">Hapus</button></form></div>
                    @endif
                </td></tr>
        @empty
            <tr><td colspan="8">Belum ada barang yang cocok.</td></tr>
        @endforelse
        </tbody>
    </table></div>{{ $daftar->links() }}</div>
</x-layout>
