<footer class="panel-footer">
    <span>Menampilkan {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} {{ $label }}</span>
    @if ($items->hasPages() || $items->currentPage() > 1)
        <nav class="pagination" aria-label="Halaman {{ $label }}">
            @if ($items->previousPageUrl())
                <a href="{{ $items->previousPageUrl() }}">Sebelumnya</a>
            @else
                <span class="inactive">Sebelumnya</span>
            @endif
            @if ($items->currentPage() <= $items->lastPage())
                <span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span>
            @else
                <a href="{{ $items->url(1) }}">Halaman pertama</a>
            @endif
            @if ($items->nextPageUrl())
                <a href="{{ $items->nextPageUrl() }}">Berikutnya</a>
            @else
                <span class="inactive">Berikutnya</span>
            @endif
        </nav>
    @endif
</footer>
