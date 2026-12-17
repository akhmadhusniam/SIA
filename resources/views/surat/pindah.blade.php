<x-layout title="Surat Keterangan Pindah Sekolah">
    <form class="kartu" method="post" action="{{ route('surat.pindah', $siswa) }}" style="max-width: 560px">
        @csrf
        <p>Untuk <strong>{{ $siswa->nama }}</strong> (NIS {{ $siswa->nis }}). Nomor surat diberikan otomatis dan tercatat di agenda surat keluar.</p>
        <x-input name="sekolah_tujuan" label="Sekolah tujuan" placeholder="SD Negeri 2 Kota Baru, Kab. Contoh" required maxlength="255" />
        <x-input name="alasan" label="Alasan pindah" placeholder="mengikuti orang tua pindah tugas" required maxlength="255" />
        <p><label class="cek"><input type="checkbox" name="ubah_status" value="1" @checked(old('ubah_status', true))> Ubah status siswa menjadi Pindah dan nonaktifkan akunnya</label></p>
        <p class="aksi"><button>Buat dan cetak</button> <a class="tombol lunak" href="{{ route('siswa.index') }}">Batal</a></p>
    </form>
</x-layout>
