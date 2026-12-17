@php $jam = now()->hour; @endphp
<p class="sapa">Selamat {{ $jam < 11 ? 'pagi' : ($jam < 15 ? 'siang' : ($jam < 18 ? 'sore' : 'malam')) }}, <strong>{{ auth()->user()->name }}</strong>
    · {{ today()->translatedFormat('l, d F Y') }}@if ($tahun) · Tahun ajaran {{ $tahun->nama }}, semester {{ $tahun->semester_aktif }}@endif</p>
