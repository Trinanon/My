@extends('layouts.app')

@section('title', 'Admin')
@section('content')
<header class="page-header">
    <p>Administration</p>
    <h1>Users &amp; Login Activity</h1>
    <p>Passwords are never shown; only secure hashes are stored.</p>
</header>
@if($recoveryCode)
    <section class="panel">
        <h2>New recovery code for {{ $recoveryUsername }}</h2>
        <label for="issued-recovery-code">Recovery code</label>
        <input id="issued-recovery-code" type="text" value="{{ $recoveryCode }}" readonly
            aria-label="New recovery code">
        <p>This code is shown once. Share it securely; issuing another code replaces this one.</p>
    </section>
@endif
<h2>Users</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>ID</th><th>Username</th><th>Role</th><th>Created</th><th>Last login</th><th>Recovery</th></tr></thead>
        <tbody>
        @foreach($users as $user)
            <tr>
                <td>{{ $user->id }}</td><td>{{ $user->username }}</td><td>{{ $user->role }}</td>
                <td>{{ $user->created_at->format('Y-m-d H:i') }}</td>
                <td>{{ $user->login_logs_max_logged_at ? \Illuminate\Support\Carbon::parse($user->login_logs_max_logged_at)->format('Y-m-d H:i') : 'Never' }}</td>
                <td>
                    <form method="post" action="{{ route('admin.users.recovery-code', $user) }}">
                        @csrf
                        <button class="button secondary" type="submit">Issue new code</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<h2>Recent logins (latest 100)</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>Username</th><th>Time</th><th>IP address</th><th>Browser</th></tr></thead>
        <tbody>
        @foreach($logins as $login)
            <tr><td>{{ $login->user->username }}</td><td>{{ $login->logged_at->format('Y-m-d H:i') }}</td><td>{{ $login->ip_address ?: '—' }}</td><td>{{ $login->user_agent ?: '—' }}</td></tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
