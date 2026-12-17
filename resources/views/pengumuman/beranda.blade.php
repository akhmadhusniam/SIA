@if ($pengumuman->isNotEmpty())
    <section class="kartu"><h2>Pengumuman</h2>
        @foreach ($pengumuman as $p)
            <article class="pengumuman">
                <h3>{{ $p->judul }} <small class="redup">{{ $p->created_at->translatedFormat('d F Y') }}</small></h3>
                <p>{{ $p->isi }}</p>
            </article>
        @endforeach
    </section>
@endif
