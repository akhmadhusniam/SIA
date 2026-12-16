<x-layout :title="$guru ? 'Ubah Guru' : 'Tambah Guru'">
    <form class="kartu" method="post" action="{{ $guru ? route('guru.update', $guru) : route('guru.store') }}">
        @csrf
        @if ($guru)
            @method('put')
        @endif
        <div class="grid">
            <x-input name="nip" label="NIP (menjadi username, boleh kosong)" :value="$guru?->nip" maxlength="30" />
            <x-input name="nama" label="Nama lengkap dan gelar" :value="$guru?->nama" required />
            <x-select name="jenis_kelamin" label="Jenis kelamin" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']" :value="$guru?->jenis_kelamin" />
            <x-input name="telepon" label="Telepon" type="tel" :value="$guru?->telepon" maxlength="20" />
            <x-select name="aktif" label="Status" :options="[1 => 'Aktif', 0 => 'Nonaktif']" :value="(int) ($guru?->aktif ?? true)" />
        </div>
        <p class="aksi"><button>Simpan</button> <a class="tombol lunak" href="{{ route('guru.index') }}">Batal</a></p>
    </form>
</x-layout>
