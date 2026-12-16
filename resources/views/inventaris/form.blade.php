<x-layout :title="$barang ? 'Ubah Barang' : 'Tambah Barang'">
    <form class="kartu" method="post" action="{{ $barang ? route('inventaris.update', $barang) : route('inventaris.store') }}">
        @csrf
        @if ($barang)
            @method('put')
        @endif
        <div class="grid">
            <x-input name="kode" label="Kode barang" :value="$barang?->kode" required maxlength="30" />
            <x-input name="nama" label="Nama barang" :value="$barang?->nama" required />
            <x-input name="lokasi" label="Lokasi/ruang" :value="$barang?->lokasi" required maxlength="100" />
            <x-input name="baik" label="Jumlah baik" type="number" min="0" :value="$barang?->baik ?? 0" required />
            <x-input name="rusak_ringan" label="Jumlah rusak ringan" type="number" min="0" :value="$barang?->rusak_ringan ?? 0" required />
            <x-input name="rusak_berat" label="Jumlah rusak berat" type="number" min="0" :value="$barang?->rusak_berat ?? 0" required />
            <x-input name="tahun_perolehan" label="Tahun perolehan (opsional)" type="number" min="1900" max="{{ now()->year }}" :value="$barang?->tahun_perolehan" />
            <x-input name="sumber_dana" label="Sumber dana (opsional)" :value="$barang?->sumber_dana" maxlength="50" />
        </div>
        <p class="aksi"><button>Simpan</button> <a class="tombol lunak" href="{{ route('inventaris.index') }}">Batal</a></p>
    </form>
</x-layout>
