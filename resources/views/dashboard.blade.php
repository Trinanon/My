@extends('layouts.app')

@section('title', 'Dashboard')
@section('content')
<header class="dashboard-welcome">
    <div>
        <p class="eyebrow">OVERVIEW</p>
        <h1>Welcome back, {{ auth()->user()->username }}</h1>
        <p>Here’s a quick look at your account.</p>
    </div>
    <a class="button" href="{{ route('riot.index') }}">Manage Riot IDs <span aria-hidden="true">→</span></a>
</header>
<section class="dashboard-grid" aria-label="Account overview">
    <article class="summary-card">
        <div class="summary-card-heading"><span class="summary-icon icon-blue">#</span><span class="summary-label">GAME ACCOUNTS</span></div>
        <strong class="summary-value">{{ $riotAccountCount }}</strong>
        <p>Saved Riot IDs</p>
        <a class="card-link" href="{{ route('riot.index') }}">View accounts <span aria-hidden="true">→</span></a>
    </article>
    <article class="summary-card">
        <div class="summary-card-heading"><span class="summary-icon icon-purple">U</span><span class="summary-label">YOUR PROFILE</span></div>
        <strong class="summary-title">Profile</strong>
        <p>Keep your account details up to date.</p>
        <a class="card-link" href="{{ route('profile.edit') }}">Manage profile <span aria-hidden="true">→</span></a>
    </article>
    <article class="summary-card">
        <div class="summary-card-heading"><span class="summary-icon icon-green">✓</span><span class="summary-label">SECURITY</span></div>
        <strong class="summary-title">Protected</strong>
        <p>Your password is stored as a secure hash.</p>
        <a class="card-link" href="{{ route('settings.edit') }}">Account settings <span aria-hidden="true">→</span></a>
    </article>
</section>
<section class="dashboard-note">
    <div class="note-mark">i</div>
    <div>
        <h2>Keep your account safe</h2>
        <p>The Riot IDs page needs only your Name#Tag. If you choose to save account credentials, use Save IDs; passwords there are encrypted and can only be revealed after confirming your website password.</p>
    </div>
    <a href="{{ route('riot.index') }}">Go to Riot IDs <span aria-hidden="true">→</span></a>
</section>
@endsection
