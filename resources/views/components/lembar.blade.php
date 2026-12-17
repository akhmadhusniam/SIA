<section class="lembar">
    <header class="kop {{ config('sekolah.logo') ? 'berlogo' : '' }}">
        @if (config('sekolah.logo'))
            <img src="{{ route('logo') }}" alt="">
        @endif
        <h1>{{ config('sekolah.nama') }}</h1>
        <div>{{ config('sekolah.alamat') }}, {{ config('sekolah.kota') }}. Telp. {{ config('sekolah.telepon') }}</div>
    </header>
    {{ $slot }}
</section>
