@php
    $hari = collect(range(1, $awal->daysInMonth))->map(fn ($d) => $awal->copy()->day($d));
    $efektifSet = $efektif->flip();
@endphp
<x-cetak :title="'Daftar hadir '.$kelas->nama.' '.$awal->translatedFormat('F Y')" massal>
    <style>@page { size: A4 landscape; margin: 10mm; }</style>
    {{-- Tanpa kop surat supaya satu kelas (maksimal 28 siswa) muat di satu halaman. --}}
    <section class="lembar lanskap">
        <h2>DAFTAR HADIR SISWA<small>{{ config('sekolah.nama') }}</small></h2>
        <table class="identitas">
            <tr><td>Kelas: <strong>{{ $kelas->nama }}</strong></td><td>Wali kelas: <strong>{{ $kelas->wali?->nama ?? '-' }}</strong></td>
                <td>Bulan: <strong>{{ $awal->translatedFormat('F Y') }}</strong></td><td>Tahun ajaran: <strong>{{ $kelas->tahunAjaran->nama }}</strong></td></tr>
        </table>
        <table class="data daftar-hadir">
            <thead>
                <tr><th rowspan="2">No</th><th rowspan="2">Nama</th><th colspan="{{ $hari->count() }}">Tanggal</th><th colspan="4">Jumlah</th></tr>
                <tr>
                    @foreach ($hari as $h)
                        <th{!! isset($efektifSet[$h->toDateString()]) ? '' : ' class="libur"' !!}>{{ $h->day }}</th>
                    @endforeach
                    <th>H</th><th>S</th><th>I</th><th>A</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($kelas->siswa as $s)
                @php($status = $s->absensi->mapWithKeys(fn ($a) => [$a->tanggal->toDateString() => $a->status]))
                <tr><td>{{ $loop->iteration }}</td><td class="nama">{{ $s->nama }}</td>
                    @foreach ($hari as $h)
                        @php($t = $h->toDateString())
                        <td{!! isset($efektifSet[$t]) ? '' : ' class="libur"' !!}>{{ match ($status[$t] ?? null) { 'H' => '✓', null => '', default => $status[$t] } }}</td>
                    @endforeach
                    @foreach (['H', 'S', 'I', 'A'] as $kode)
                        <td>{{ $status->filter(fn ($x) => $x === $kode)->count() ?: '' }}</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
        <p class="keterangan">Keterangan: ✓ hadir, S sakit, I izin, A alpa (tanpa keterangan); kolom berarsir hari Minggu atau hari libur.
            Hari efektif: {{ $efektif->count() }} hari.
            @if ($libur->isNotEmpty())
                Hari libur:
                @foreach ($libur as $l)
                    {{ $l->mulai->equalTo($l->selesai) ? $l->mulai->translatedFormat('j M') : $l->mulai->translatedFormat('j M').'–'.$l->selesai->translatedFormat('j M') }} ({{ $l->keterangan }}){{ $loop->last ? '.' : ';' }}
                @endforeach
            @endif
        </p>
        <div class="ttd">
            <div>Mengetahui,<br>Kepala Sekolah<div class="ruang"></div><strong>{{ config('sekolah.kepala') }}</strong><br>NIP {{ config('sekolah.kepala_nip') }}</div>
            <div>{{ config('sekolah.kota') }}, {{ $awal->copy()->endOfMonth()->translatedFormat('d F Y') }}<br>Wali Kelas<div class="ruang"></div><strong>{{ $kelas->wali?->nama ?? '....................' }}</strong><br>NIP {{ $kelas->wali?->nip ?? '-' }}</div>
        </div>
    </section>
</x-cetak>
