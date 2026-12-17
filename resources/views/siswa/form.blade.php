<x-layout :title="$siswa ? 'Ubah Siswa' : 'Tambah Siswa'">
    <form class="kartu" method="post" action="{{ $siswa ? route('siswa.update', $siswa) : route('siswa.store') }}">
        @csrf
        @if ($siswa)
            @method('put')
        @endif
        <div class="grid">
            <x-input name="nis" label="NIS (menjadi username)" :value="$siswa?->nis" required maxlength="20" />
            <x-input name="nisn" label="NISN (10 digit, opsional)" :value="$siswa?->nisn" inputmode="numeric" maxlength="10" />
            <x-input name="nama" label="Nama lengkap" :value="$siswa?->nama" required />
            <x-select name="jenis_kelamin" label="Jenis kelamin" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']" :value="$siswa?->jenis_kelamin" />
            <x-select name="agama" label="Agama" :options="array_combine(\App\Models\Siswa::AGAMA, \App\Models\Siswa::AGAMA)" :value="$siswa?->agama" kosong="Belum diisi" />
            <x-input name="tempat_lahir" label="Tempat lahir" :value="$siswa?->tempat_lahir" required />
            <x-input name="tanggal_lahir" label="Tanggal lahir" type="date" :value="$siswa?->tanggal_lahir->toDateString()" required />
            <x-input name="alamat" label="Alamat" :value="$siswa?->alamat" required maxlength="500" />
            <x-input name="nama_ayah" label="Nama ayah" :value="$siswa?->nama_ayah" maxlength="255" />
            <x-input name="pekerjaan_ayah" label="Pekerjaan ayah" :value="$siswa?->pekerjaan_ayah" maxlength="100" />
            <x-input name="nama_ibu" label="Nama ibu" :value="$siswa?->nama_ibu" maxlength="255" />
            <x-input name="pekerjaan_ibu" label="Pekerjaan ibu" :value="$siswa?->pekerjaan_ibu" maxlength="100" />
            <x-input name="nama_wali" label="Nama orang tua/wali" :value="$siswa?->nama_wali" required />
            <x-input name="telepon_wali" label="Telepon orang tua/wali" type="tel" :value="$siswa?->telepon_wali" maxlength="20" />
            <x-select name="status" label="Status" :options="\App\Models\Siswa::STATUS" :value="$siswa?->status ?? 'aktif'" />
        </div>
        <p class="aksi"><button>Simpan</button> <a class="tombol lunak" href="{{ route('siswa.index') }}">Batal</a></p>
    </form>
</x-layout>
