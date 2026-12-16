<x-cetak title="Surat Keterangan">
    <h2>SURAT KETERANGAN<br><small>Nomor: {{ $surat->nomor_surat }}</small></h2>
    <p>Yang bertanda tangan di bawah ini, Kepala {{ config('sekolah.nama') }}, menerangkan bahwa:</p>
    <table class="identitas">
        <tr><td>Nama</td><td>: {{ $surat->siswa->nama }}</td></tr>
        <tr><td>NIS / NISN</td><td>: {{ $surat->siswa->nis }} / {{ $surat->siswa->nisn ?? '-' }}</td></tr>
        <tr><td>Tempat, tanggal lahir</td><td>: {{ $surat->siswa->tempat_lahir }}, {{ $surat->siswa->tanggal_lahir->translatedFormat('d F Y') }}</td></tr>
        <tr><td>Alamat</td><td>: {{ $surat->siswa->alamat }}</td></tr>
        <tr><td>Nama orang tua/wali</td><td>: {{ $surat->siswa->nama_wali }}</td></tr>
    </table>
    <p>adalah benar siswa aktif {{ config('sekolah.nama') }}{{ $kelas ? ", kelas {$kelas->nama}, tahun ajaran {$tahun->nama}" : '' }}.</p>
    <p>Surat keterangan ini dibuat untuk keperluan {{ $surat->keperluan }}, agar dapat dipergunakan sebagaimana mestinya.</p>
    <div class="ttd"><div></div><div>{{ config('sekolah.kota') }}, {{ $surat->tanggal->translatedFormat('d F Y') }}<br>Kepala Sekolah<div class="ruang"></div><strong>{{ config('sekolah.kepala') }}</strong><br>NIP {{ config('sekolah.kepala_nip') }}</div></div>
</x-cetak>
