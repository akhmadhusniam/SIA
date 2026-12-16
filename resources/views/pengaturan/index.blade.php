<x-layout title="Pengaturan">
    <form class="kartu" method="post" action="{{ route('pengaturan.update') }}" enctype="multipart/form-data">
        @csrf
        @method('put')
        <h2>Identitas sekolah</h2>
        <p class="redup">Dipakai di kop rapor, kuitansi, dan surat.</p>
        <div class="grid">
            <x-input name="nama" label="Nama sekolah" :value="config('sekolah.nama')" required />
            <x-input name="kode" label="Kode untuk nomor surat" :value="config('sekolah.kode')" required maxlength="20" />
            <x-input name="alamat" label="Alamat" :value="config('sekolah.alamat')" required />
            <x-input name="kota" label="Kota/kabupaten" :value="config('sekolah.kota')" required maxlength="100" />
            <x-input name="telepon" label="Telepon" type="tel" :value="config('sekolah.telepon')" maxlength="30" />
            <x-input name="kepala" label="Nama kepala sekolah" :value="config('sekolah.kepala')" required />
            <x-input name="kepala_nip" label="NIP kepala sekolah" :value="config('sekolah.kepala_nip')" maxlength="30" />
        </div>
        <p><label for="logo">Logo (PNG atau JPG, maksimal 1 MB)</label>
            <input id="logo" name="logo" type="file" accept=".png,.jpg,.jpeg"></p>
        @if (config('sekolah.logo'))
            <p class="aksi"><img src="{{ route('logo') }}" alt="Logo saat ini" style="height: 4rem">
                <label class="cek"><input type="checkbox" name="hapus_logo" value="1"> Hapus logo</label></p>
        @endif
        <p><button>Simpan pengaturan</button></p>
    </form>
    <section class="kartu">
        <h2>Cadangan data</h2>
        <p>Berisi seluruh database, scan surat, logo, dan berkas PPDB. Simpan di luar komputer ini, misalnya di flashdisk, dan jaga kerahasiaannya karena memuat data pribadi siswa.</p>
        <form method="post" action="{{ route('pengaturan.cadangan') }}" data-unduh>@csrf <button class="lunak">Buat dan unduh cadangan</button></form>
    </section>
</x-layout>
