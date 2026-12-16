@if ($paginator->hasPages())
    <nav class="halaman" aria-label="Halaman">
        <span class="redup">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }} ({{ $paginator->total() }} data)</span>
        <span class="aksi">
            @if (! $paginator->onFirstPage())
                <a class="tombol lunak kecil" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>
            @endif
            @if ($paginator->hasMorePages())
                <a class="tombol lunak kecil" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
            @endif
        </span>
    </nav>
@endif
