@php($judul = ['pindah' => 'Surat Keterangan Pindah Sekolah', 'masuk' => 'Surat Keterangan Pindah Masuk'][$surat->jenis] ?? 'Surat Keterangan')
@php($pindah = in_array($surat->jenis, ['pindah', 'masuk'], true))
@php($s = $surat->siswa)
<x-cetak :title="$judul">
    <h2>{{ Str::upper($judul) }}<br><small>Nomor: {{ $surat->nomor_surat }}</small></h2>
    <p>Yang bertanda tangan di bawah ini, Kepala {{ config('sekolah.nama') }}, menerangkan bahwa:</p>
    <table class="identitas">
        <tr><td>Nama</td><td>: {{ $surat->siswa->nama }}</td></tr>
        <tr><td>NIS / NISN</td><td>: {{ $surat->siswa->nis }} / {{ $surat->siswa->nisn ?? '-' }}</td></tr>
        <tr><td>Tempat, tanggal lahir</td><td>: {{ $surat->siswa->tempat_lahir }}, {{ $surat->siswa->tanggal_lahir->translatedFormat('d F Y') }}</td></tr>
        @if ($pindah)
            <tr><td>Jenis kelamin</td><td>: {{ $surat->siswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
            <tr><td>Kelas</td><td>: {{ $kelas?->nama ?? '-' }}</td></tr>
        @endif
        <tr><td>Agama</td><td>: {{ $s->agama ?? '-' }}</td></tr>
        <tr><td>Alamat</td><td>: {{ $surat->siswa->alamat }}</td></tr>
        @if ($s->nama_ayah || $s->nama_ibu)
            <tr><td>Nama ayah</td><td>: {{ $s->nama_ayah ?? '-' }}</td></tr>
            <tr><td>Pekerjaan ayah</td><td>: {{ $s->pekerjaan_ayah ?? '-' }}</td></tr>
            <tr><td>Nama ibu</td><td>: {{ $s->nama_ibu ?? '-' }}</td></tr>
            <tr><td>Pekerjaan ibu</td><td>: {{ $s->pekerjaan_ibu ?? '-' }}</td></tr>
        @endif
        {{-- Wali hanya dicantumkan jika orang lain, atau jika nama ayah dan ibu belum diisi. --}}
        @unless (in_array($s->nama_wali, [$s->nama_ayah, $s->nama_ibu], true))
            <tr><td>Nama orang tua/wali</td><td>: {{ $s->nama_wali }}</td></tr>
        @endunless
    </table>
    @if ($surat->jenis === 'masuk')
        <p>telah diterima sebagai siswa pindahan dari <strong>{{ $surat->pihak }}</strong> di {{ config('sekolah.nama') }}{{ $kelas ? ", kelas {$kelas->nama}, tahun ajaran {$tahun->nama}" : '' }},
            terhitung sejak {{ $surat->tanggal->translatedFormat('d F Y') }}{{ $surat->keperluan ? ", berdasarkan surat pindah dari sekolah asal nomor {$surat->keperluan}" : '' }}.</p>
        <p>Surat keterangan ini dibuat agar dapat dipergunakan sebagaimana mestinya.</p>
    @elseif ($pindah)
        <p>adalah benar siswa {{ config('sekolah.nama') }}{{ $kelas ? ", tahun ajaran {$tahun->nama}" : '' }}, yang atas permintaan orang tua/wali pindah ke
            <strong>{{ $surat->pihak }}</strong> dengan alasan {{ $surat->keperluan }}.</p>
        <p>Sejak tanggal surat ini, yang bersangkutan tidak lagi tercatat sebagai siswa {{ config('sekolah.nama') }}.
            Surat keterangan ini dibuat agar dapat dipergunakan sebagaimana mestinya.</p>
    @else
        <p>adalah benar siswa aktif {{ config('sekolah.nama') }}{{ $kelas ? ", kelas {$kelas->nama}, tahun ajaran {$tahun->nama}" : '' }}.</p>
        <p>Surat keterangan ini dibuat untuk keperluan {{ $surat->keperluan }}, agar dapat dipergunakan sebagaimana mestinya.</p>
    @endif
    <div class="ttd"><div></div><div>{{ config('sekolah.kota') }}, {{ $surat->tanggal->translatedFormat('d F Y') }}<br>Kepala Sekolah<div class="ruang"></div><strong>{{ config('sekolah.kepala') }}</strong><br>NIP {{ config('sekolah.kepala_nip') }}</div></div>
</x-cetak>
