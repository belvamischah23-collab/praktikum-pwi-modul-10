@extends('game.layouts.admin')

@section('page_title', 'Cards')

@section('content')
<section class="intro">
    <h1>Card Management</h1>
    <p>Kelola katalog kartu MediClash.</p>
</section>

@if (session('success'))
    <div class="alert-success" role="status">{{ session('success') }}</div>
@endif

<section class="stats" aria-label="Statistik kartu">
    <article class="stat">
        <span>Total Cards</span>
        <strong>{{ number_format($stats['total']) }}</strong>
        <small>Seluruh kartu terdaftar</small>
    </article>
    <article class="stat">
        <span>Active Cards</span>
        <strong class="green">{{ number_format($stats['active']) }}</strong>
        <small>Kartu aktif pada katalog</small>
    </article>
    <article class="stat">
        <span>Inactive Cards</span>
        <strong class="red">{{ number_format($stats['inactive']) }}</strong>
        <small>Kartu dinonaktifkan</small>
    </article>
</section>

<section class="panel" aria-labelledby="card-directory">
    <div class="panel-heading">
        <div>
            <h2 id="card-directory">Card Catalog</h2>
            <p>{{ number_format($cards->total()) }} kartu ditemukan</p>
        </div>
        <a class="card-primary" href="{{ route('game.cards.create') }}">+ Add Card</a>
    </div>

    <div class="player-toolbar">
        <form method="GET" action="{{ route('game.cards.index') }}" class="search">
            <label for="card-search" class="sr-only">Cari nama atau kode kartu</label>
            <input type="search" id="card-search" name="q" value="{{ $search }}" maxlength="100" placeholder="Cari nama atau kode...">
            <label for="card-type" class="sr-only">Filter tipe kartu</label>
            <select id="card-type" name="type">
                <option value="all" @selected($type === 'all')>All Types</option>
                @foreach ($types as $value)
                    <option value="{{ $value }}" @selected($type === $value)>{{ ucfirst($value) }}</option>
                @endforeach
            </select>
            <label for="card-status" class="sr-only">Filter status kartu</label>
            <select id="card-status" name="status">
                <option value="all" @selected($status === 'all')>All Status</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
            </select>
            <button class="button-secondary" type="submit">Filter</button>
            @if ($search !== '' || $type !== 'all' || $status !== 'all')
                <a class="reset" href="{{ route('game.cards.index') }}">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-scroll">
        <table class="dashboard-table card-table">
            <thead>
                <tr><th scope="col">Card Code</th><th scope="col">Name</th><th scope="col">Type</th><th scope="col">Damage</th><th scope="col">Status</th><th scope="col">Action</th></tr>
            </thead>
            <tbody>
                @forelse ($cards as $card)
                    <tr>
                        <td class="card-code">{{ $card->card_code }}</td>
                        <td>{{ $card->name }}</td>
                        <td>{{ ucfirst($card->type) }}</td>
                        <td>{{ $card->damage }}</td>
                        <td><span class="status {{ $card->is_active ? 'active' : 'banned' }}">{{ $card->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td><a class="detail-link" href="{{ route('game.cards.edit', $card) }}">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada kartu yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <footer class="panel-footer">
        <span>Menampilkan {{ $cards->firstItem() ?? 0 }}–{{ $cards->lastItem() ?? 0 }} dari {{ $cards->total() }} kartu</span>
        @if ($cards->hasPages())
            <nav class="pagination" aria-label="Pagination">
                @if ($cards->previousPageUrl())
                    <a href="{{ $cards->previousPageUrl() }}">Sebelumnya</a>
                @else
                    <span class="inactive">Sebelumnya</span>
                @endif
                <span>{{ $cards->currentPage() }} / {{ $cards->lastPage() }}</span>
                @if ($cards->nextPageUrl())
                    <a href="{{ $cards->nextPageUrl() }}">Berikutnya</a>
                @else
                    <span class="inactive">Berikutnya</span>
                @endif
            </nav>
        @endif
    </footer>
</section>
@endsection
