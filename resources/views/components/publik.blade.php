@props(['title'])
<!DOCTYPE html>
<html lang="id">
<head><x-kepala :title="$title" /></head>
<body>
<main class="publik">
    <p class="redup">{{ config('sekolah.nama') }}</p>
    <h1>{{ $title }}</h1>
    {{ $slot }}
    <p class="aksi"><a href="{{ route('ppdb.daftar') }}">Formulir pendaftaran</a> <a href="{{ route('ppdb.status') }}">Cek status</a> <a href="{{ route('login') }}">Masuk SIMS</a></p>
</main>
</body>
</html>
