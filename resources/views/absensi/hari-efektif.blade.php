<p class="redup">Hari efektif: {{ $efektif->count() }} hari (Senin-Sabtu di luar hari libur).</p>
@if ($belumDicatat->isNotEmpty())
    <p class="pesan gagal">Belum ada absensi pada {{ $belumDicatat->count() }} hari efektif:
        @foreach ($belumDicatat as $t)
            <a href="{{ $rute($t) }}">{{ \Illuminate\Support\Carbon::parse($t)->translatedFormat('j M') }}</a>{{ $loop->last ? '' : ',' }}
        @endforeach
    </p>
@endif
