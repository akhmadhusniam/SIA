<x-layout title="Surat Keterangan Pindah Masuk">
    <form class="kartu" method="post" action="{{ route('surat.pindah-masuk', $siswa) }}" style="max-width: 560px">
        @csrf
        <p>Untuk <strong>{{ $siswa->nama }}</strong> (NIS {{ $siswa->nis }}), diterima di kelas <strong>{{ $kelas?->nama ?? '-' }}</strong>.
            Nomor surat diberikan otomatis dan tercatat di agenda surat keluar.</p>
        @unless ($kelas)
            <p class="pesan gagal">Siswa ini belum masuk kelas di tahun ajaran aktif, jadi kelas tidak tercantum di surat. Masukkan dulu lewat menu Kelas.</p>
        @endunless
        <x-input name="sekolah_asal" label="Sekolah asal" placeholder="SD Negeri 1 Kota Lama, Kab. Contoh" required maxlength="255" />
        <x-input name="nomor_surat_asal" label="Nomor surat pindah dari sekolah asal (opsional)" maxlength="100" />
        <p class="aksi"><button>Buat dan cetak</button> <a class="tombol lunak" href="{{ route('siswa.index') }}">Batal</a></p>
    </form>
</x-layout>
