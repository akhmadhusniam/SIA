<!DOCTYPE html>
<html lang="id">
<head><x-kepala title="Masuk" /></head>
<body>
<main class="masuk">
    <div class="kartu">
        <h1>Masuk</h1>
        <p class="redup">Sistem Informasi Administrasi Sekolah<br>{{ config('sekolah.nama') }}</p>
        <form method="post" action="{{ route('login') }}">
            @csrf
            <x-input name="username" label="Username (NIS/NIP)" required autofocus autocomplete="username" />
            <x-input name="password" label="Password" type="password" required autocomplete="current-password" />
            <button>Masuk</button>
        </form>
        <p class="redup">Lupa password? Minta reset ke tata usaha.</p>
        @if (config('sekolah.ppdb'))
            <p><a href="{{ route('ppdb.daftar') }}">Pendaftaran siswa baru</a></p>
        @endif
    </div>
</main>
</body>
</html>
