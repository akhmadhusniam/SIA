<x-layout title="Surat Keterangan Siswa">
    <form class="kartu" method="post" action="{{ route('surat.keterangan', $siswa) }}" style="max-width: 560px">
        @csrf
        <p>Untuk <strong>{{ $siswa->nama }}</strong> (NIS {{ $siswa->nis }}). Nomor surat diberikan otomatis dan tercatat di agenda surat keluar.</p>
        <x-input name="keperluan" label="Keperluan" placeholder="pengajuan beasiswa" required maxlength="255" />
        <p class="aksi"><button>Buat dan cetak</button> <a class="tombol lunak" href="{{ route('siswa.index') }}">Batal</a></p>
    </form>
</x-layout>
