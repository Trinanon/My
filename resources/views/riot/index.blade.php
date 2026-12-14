@extends('layouts.app')

@section('title', 'Riot IDs')
@section('content')
<header class="page-header">
    <p>Game accounts</p>
    <h1>Riot IDs</h1>
    <p>Save Riot IDs only. Never enter your Riot password here.</p>
</header>
@if(session('rank_error'))
    <p class="notice error" role="alert">{{ session('rank_error') }}</p>
@endif
<form class="panel" method="post" action="{{ route('riot.store') }}">
    @csrf
    <label for="riot_id">In-game name</label>
    <input id="riot_id" name="riot_id" value="{{ old('riot_id') }}" placeholder="e.g. Name#Tag" maxlength="41" required>
    <label for="region">Region</label>
    <select id="region" name="region" required>
        @foreach(['AP' => 'Asia Pacific', 'NA' => 'North America', 'EU' => 'Europe', 'KR' => 'Korea'] as $code => $name)
            <option value="{{ $code }}" @selected(old('region', 'AP') === $code)>{{ $name }}</option>
        @endforeach
    </select>
    <button class="button" type="submit">Save Riot ID</button>
</form>
@if($accounts->count() > 1)
    <p class="account-reorder-hint">Drag cards up or down to reorder.</p>
    <form data-sort-form action="{{ route('riot.reorder') }}" method="post" class="visually-hidden">
        @csrf
    </form>
    <p class="notice error" data-sort-error role="alert" hidden></p>
    <p class="visually-hidden" data-sort-status role="status" aria-live="polite"></p>
@endif
<section class="account-list" data-sortable-list aria-label="Saved Riot IDs">
    @forelse($accounts as $account)
        <article class="card account-card" data-sortable-item data-sort-id="{{ $account->id }}" @if($accounts->count() > 1) draggable="true" @endif>
            <div class="account-details">
                <h2>{{ $account->game_name }}#{{ $account->tagline }}</h2>
                <p>{{ $account->region }} · Current Rating: {{ $account->rank ?: 'Not set' }}</p>
            </div>
            <div class="actions">
                <form method="post" action="{{ route('riot.refresh-rank', $account) }}">
                    @csrf
                    <button class="button secondary" type="submit">Refresh Rank</button>
                </form>
                <a target="_blank" rel="noopener noreferrer" href="https://tracker.gg/valorant/profile/riot/{{ rawurlencode($account->game_name.'#'.$account->tagline) }}/overview">Open Tracker</a>
                <form method="post" action="{{ route('riot.destroy', $account) }}">
                    @csrf
                    @method('delete')
                    <button class="button danger" type="submit">Remove</button>
                </form>
            </div>
        </article>
    @empty
        <p>No Riot IDs saved yet.</p>
    @endforelse
</section>
@if($accounts->count() > 1)
    <script src="{{ asset('js/sortable-cards.js') }}" defer></script>
@endif
@endsection
