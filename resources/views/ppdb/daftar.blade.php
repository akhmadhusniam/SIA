<x-publik title="Pendaftaran Siswa Baru">
    @if (! $tahun)
        <p class="kartu">Pendaftaran sedang ditutup. Hubungi sekolah{{ config('sekolah.telepon') ? ' di '.config('sekolah.telepon') : '' }} untuk informasi jadwal pendaftaran.</p>
    @else
        <form class="kartu" method="post" action="{{ route('ppdb.daftar') }}" enctype="multipart/form-data">
            @csrf
            <p>Tahun ajaran {{ $tahun->nama }}. Isi sesuai akta kelahiran. Data ini hanya dipakai sekolah untuk penerimaan siswa baru.</p>
            <div class="grid">
                <x-input name="nama" label="Nama lengkap anak" required />
                <x-select name="jenis_kelamin" label="Jenis kelamin" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']" kosong="Pilih" required />
                <x-select name="agama" label="Agama" :options="array_combine(\App\Models\Siswa::AGAMA, \App\Models\Siswa::AGAMA)" kosong="Pilih" required />
                <x-input name="tempat_lahir" label="Tempat lahir" required />
                <x-input name="tanggal_lahir" label="Tanggal lahir" type="date" max="{{ today()->toDateString() }}" required />
                <x-input name="alamat" label="Alamat" required maxlength="500" />
                <x-input name="asal_sekolah" label="Asal TK/PAUD (opsional)" />
                <x-input name="nisn" label="NISN (opsional, 10 digit)" inputmode="numeric" maxlength="10" />
                <x-input name="nama_ayah" label="Nama ayah kandung (opsional)" maxlength="255" />
                <x-input name="pekerjaan_ayah" label="Pekerjaan ayah (opsional)" maxlength="100" />
                <x-input name="nama_ibu" label="Nama ibu kandung" required maxlength="255" />
                <x-input name="pekerjaan_ibu" label="Pekerjaan ibu (opsional)" maxlength="100" />
                <x-input name="nama_wali" label="Nama orang tua/wali yang bisa dihubungi" required autocomplete="name" />
                <x-input name="telepon_wali" label="Telepon orang tua/wali" type="tel" required maxlength="20" autocomplete="tel" />
                @foreach (\App\Models\Pendaftar::BERKAS as $kolom => $label)
                    <x-input :name="$kolom" :label="$label.' (opsional)'" type="file" accept=".pdf,.jpg,.jpeg,.png" />
                @endforeach
            </div>
            <p class="redup">Akta dan kartu keluarga boleh berupa foto yang jelas atau PDF, maksimal 5 MB per berkas. Jika belum ada, bawa berkasnya saat daftar ulang.</p>
            <p><button>Kirim pendaftaran</button></p>
        </form>
    @endif
</x-publik>
