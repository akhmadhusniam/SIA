@props(['title', 'massal' => false])
<!DOCTYPE html>
<html lang="id">
<head><x-kepala :title="$title" /></head>
<body>
<div class="layar aksi" style="justify-content: center; margin-top: 1rem">
    <button onclick="print()">Cetak / simpan PDF</button>
    <a class="tombol lunak" href="{{ route('dashboard') }}">Beranda</a>
</div>
{{ $atas ?? '' }}
<main>
    @if ($massal)
        {{ $slot }}
    @else
        <x-lembar>{{ $slot }}</x-lembar>
    @endif
</main>
</body>
</html>
