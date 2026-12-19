@extends('game.layouts.admin')

@section('page_title', 'Story Progress')

@section('content')
<section class="intro">
    <h1>Story Progress</h1>
    <p>Pantau autosave story per akun. Data merupakan laporan game, bukan verifikasi kemenangan.</p>
</section>
<section class="panel">
    <div class="panel-heading"><div><h2>Saved Progress</h2><p>{{ $progresses->total() }} progres ditemukan</p></div></div>
    <div class="player-toolbar">
        <form method="GET" action="{{ route('game.story.index') }}" class="search">
            <label for="story-search" class="sr-only">Cari pemain</label>
            <input type="search" id="story-search" name="q" value="{{ $search }}" placeholder="Cari username..." maxlength="20">
            <label for="story-phase" class="sr-only">Filter fase</label>
            <select id="story-phase" name="phase">
                <option value="all">All Phases</option>
                @foreach (\App\Models\StoryProgress::PHASES as $value)
                    <option value="{{ $value }}" @selected($phase === $value)>{{ ucfirst($value) }}</option>
                @endforeach
            </select>
            <button class="button-secondary" type="submit">Filter</button>
            @if ($search !== '' || $phase !== 'all')
                <a class="reset" href="{{ route('game.story.index') }}">Reset</a>
            @endif
        </form>
    </div>
    <div class="table-scroll"><table class="dashboard-table">
        <thead><tr><th scope="col">Player</th><th scope="col">Current Stage</th><th scope="col">Phase</th><th scope="col">Unlocked</th><th scope="col">Completed</th><th scope="col">Last Save (WIB)</th></tr></thead>
        <tbody>
            @forelse ($progresses as $progress)
                <tr>
                    <td><a class="detail-link" href="{{ route('game.players.show', $progress->player_id) }}">{{ $progress->player?->username ?? '—' }}</a></td>
                    <td>Babak {{ $progress->current_stage }}</td>
                    <td>{{ ucfirst($progress->phase) }}</td>
                    <td>{{ count($progress->unlocked_stages) }} / 4</td>
                    <td>
                        <progress aria-label="Babak selesai" value="{{ count($progress->completed_stages) }}" max="4"></progress>
                        {{ count($progress->completed_stages) }} / 4
                    </td>
                    <td>{{ $progress->last_saved_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada progres story yang cocok.</td></tr>
            @endforelse
        </tbody>
    </table></div>
    @include('game.battles.pagination', ['items' => $progresses, 'unit' => 'progres'])
</section>
@endsection
