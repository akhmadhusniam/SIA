@props(['title'])
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} - {{ config('sekolah.nama') }}</title>
<link rel="stylesheet" href="{{ asset('app.css') }}?v={{ filemtime(public_path('app.css')) }}">
<script>
    // Konfirmasi lewat data-konfirmasi, dan cegah klik ganda mengirim form dua kali.
    addEventListener('submit', (e) => {
        if (e.target.dataset.konfirmasi && !confirm(e.target.dataset.konfirmasi)) return e.preventDefault();
        if (e.target.method !== 'post' || 'unduh' in e.target.dataset) return; // unduhan tidak memuat ulang halaman
        setTimeout(() => e.submitter && (e.submitter.disabled = true));
    });
    addEventListener('keydown', (e) => {
        const kotak = document.querySelector('.cari input');
        if (e.key !== '/' || !kotak || e.target.closest('input, textarea, select, [contenteditable]')) return;
        e.preventDefault();
        kotak.closest('.samping').classList.add('terbuka');
        kotak.focus();
    });
    addEventListener('pageshow', () => document.querySelectorAll('button:disabled').forEach((b) => b.disabled = false));
</script>
