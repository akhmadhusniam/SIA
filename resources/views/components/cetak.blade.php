@props(['title'])
<!DOCTYPE html>
<html lang="id">
<head><x-kepala :title="$title" /></head>
<body>
<div class="layar aksi" style="justify-content: center; margin-top: 1rem">
    <button onclick="print()">Cetak / simpan PDF</button>
    <a class="tombol lunak" href="{{ route('dashboard') }}">Beranda</a>
</div>
{{ $atas ?? '' }}
<main class="lembar">
    <header class="kop {{ config('sekolah.logo') ? 'berlogo' : '' }}">
        @if (config('sekolah.logo'))
            <img src="{{ route('logo') }}" alt="">
        @endif
        <h1>{{ config('sekolah.nama') }}</h1>
        <div>{{ config('sekolah.alamat') }}, {{ config('sekolah.kota') }}. Telp. {{ config('sekolah.telepon') }}</div>
    </header>
    {{ $slot }}
</main>
</body>
</html>
