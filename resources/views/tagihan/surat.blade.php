<x-cetak title="Surat Tunggakan" massal>
    @foreach ($tagihan as $milik)
        @php($siswa = $milik->first()->siswa)
        <x-lembar>
            <h2>PEMBERITAHUAN TUNGGAKAN</h2>
            <p>Yth. Bapak/Ibu {{ $siswa->nama_wali }}<br>Orang tua/wali dari:</p>
            <table class="identitas">
                <tr><td>Nama</td><td>: {{ $siswa->nama }}</td></tr>
                <tr><td>NIS</td><td>: {{ $siswa->nis }}</td></tr>
                <tr><td>Kelas</td><td>: {{ $siswa->kelas->first()?->nama ?? '-' }}</td></tr>
            </table>
            <p>Menurut catatan kami sampai {{ today()->translatedFormat('d F Y') }}, tagihan berikut sudah melewati jatuh tempo dan belum lunas:</p>
            <table class="data">
                <thead><tr><th>Tagihan</th><th>Jatuh tempo</th><th class="angka">Nominal</th><th class="angka">Terbayar</th><th class="angka">Sisa</th></tr></thead>
                <tbody>
                @foreach ($milik as $t)
                    <tr><td>{{ $t->jenis }} {{ $t->periode }}</td><td>{{ $t->jatuh_tempo->translatedFormat('d M Y') }}</td>
                        <td class="angka">@rupiah($t->nominal)</td><td class="angka">@rupiah($t->terbayar)</td><td class="angka">@rupiah($t->sisa)</td></tr>
                @endforeach
                </tbody>
                <tfoot><tr><th colspan="4">Total tunggakan</th><th class="angka">@rupiah($milik->sum('sisa'))</th></tr></tfoot>
            </table>
            <p>Mohon kesediaan Bapak/Ibu melunasinya di tata usaha sekolah. Jika sudah membayar atau ada kendala, silakan hubungi kami dengan membawa kuitansi.</p>
            <div class="ttd"><div></div><div>{{ config('sekolah.kota') }}, {{ today()->translatedFormat('d F Y') }}<br>Kepala Sekolah<div class="ruang"></div><strong>{{ config('sekolah.kepala') }}</strong><br>NIP {{ config('sekolah.kepala_nip') }}</div></div>
        </x-lembar>
    @endforeach
</x-cetak>
