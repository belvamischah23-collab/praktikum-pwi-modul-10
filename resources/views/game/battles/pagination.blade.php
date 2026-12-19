<footer class="panel-footer">
    <span>Menampilkan {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} {{ $unit }}</span>
    @if ($items->hasPages())
        <nav class="pagination" aria-label="Pagination">
            @if ($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">Sebelumnya</a>@else<span class="inactive">Sebelumnya</span>@endif
            <span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span>
            @if ($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Berikutnya</a>@else<span class="inactive">Berikutnya</span>@endif
        </nav>
    @endif
</footer>
