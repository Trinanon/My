@extends('layouts.app')

@section('title', 'Save IDs')
@section('content')
<header class="page-header">
    <p>Saved credentials</p>
    <h1>Save IDs</h1>
    <p>Passwords are encrypted at rest. Revealing one requires your website login password and hides it again after 30 seconds.</p>
</header>
<form class="panel" method="post" action="{{ route('saved-ids.store') }}">
    @csrf
    <label for="login_id">ID</label>
    <input id="login_id" name="login_id" type="text" value="{{ old('login_id') }}" maxlength="255" autocomplete="off" required>
    <label for="riot_id">Name#Tag (optional)</label>
    <input id="riot_id" name="riot_id" type="text" value="{{ old('riot_id') }}" placeholder="e.g. Name#Tag" maxlength="41">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" maxlength="4096" autocomplete="new-password" required>
    <button class="button" type="submit">Save ID</button>
</form>
@if($credentials->count() > 1)
    <p class="account-reorder-hint">Drag cards up or down to reorder.</p>
    <form data-sort-form action="{{ route('saved-ids.reorder') }}" method="post" class="visually-hidden">
        @csrf
    </form>
    <p class="notice error" data-sort-error role="alert" hidden></p>
    <p class="visually-hidden" data-sort-status role="status" aria-live="polite"></p>
@elseif($credentials->count() === 1)
    <p class="account-reorder-hint">Add another ID to enable drag reordering.</p>
@endif
<section class="account-list" data-sortable-list aria-label="Saved IDs">
    @forelse($credentials as $credential)
        <article class="card account-card" data-sortable-item data-sort-id="{{ $credential->id }}" @if($credentials->count() > 1) draggable="true" @endif>
            <div class="account-details">
                @if($credential->riot_id)
                    <h2>{{ $credential->riot_id }}</h2>
                    <p>ID: {{ $credential->login_id }}</p>
                @else
                    <h2>{{ $credential->login_id }}</h2>
                @endif
                @if($credential->riot_id)
                    <label for="riot-id-{{ $credential->id }}">Name#Tag</label>
                    <div class="saved-id-copy">
                        <input id="riot-id-{{ $credential->id }}" type="text" value="{{ $credential->riot_id }}" readonly>
                        <button class="button secondary" type="button" data-copy-target="riot-id-{{ $credential->id }}">Copy</button>
                    </div>
                @endif
                <p class="saved-id-password">
                    Password:
                    <span id="saved-password-{{ $credential->id }}" aria-label="Password hidden">••••••••</span>
                </p>
            </div>
            <div class="actions">
                <button
                    class="button secondary"
                    type="button"
                    data-password-toggle
                    data-reveal-url="{{ route('saved-ids.reveal', $credential) }}"
                    data-password-target="saved-password-{{ $credential->id }}"
                    data-password-copy-button="saved-password-copy-{{ $credential->id }}"
                    aria-pressed="false">Show Password</button>
                <button
                    id="saved-password-copy-{{ $credential->id }}"
                    class="button secondary"
                    type="button"
                    data-copy-password-target="saved-password-{{ $credential->id }}"
                    hidden>Copy Password</button>
                <a class="button secondary" href="{{ route('saved-ids.edit', $credential) }}">Edit</a>
                <form method="post" action="{{ route('saved-ids.destroy', $credential) }}">
                    @csrf
                    @method('delete')
                    <button class="button danger" type="submit">Remove</button>
                </form>
            </div>
        </article>
    @empty
        <p>No IDs saved yet.</p>
    @endforelse
</section>
<dialog class="credential-dialog" data-reveal-dialog aria-labelledby="reveal-dialog-title">
    <form data-reveal-form method="dialog">
        @csrf
        <h2 id="reveal-dialog-title">Confirm your website password</h2>
        <p>Enter the password you use to sign in to this website.</p>
        <label for="confirmation_password">Website password</label>
        <input id="confirmation_password" type="password" autocomplete="current-password" required>
        <p class="notice error" data-reveal-error role="alert" hidden></p>
        <div class="actions">
            <button class="button secondary" type="button" data-cancel-reveal>Cancel</button>
            <button class="button" type="submit" data-confirm-reveal>Confirm</button>
        </div>
    </form>
</dialog>
<p class="visually-hidden" data-copy-status role="status" aria-live="polite"></p>
<script src="{{ asset('js/saved-ids.js') }}" defer></script>
@if($credentials->count() > 1)
    <script src="{{ asset('js/sortable-cards.js') }}" defer></script>
@endif
@endsection
