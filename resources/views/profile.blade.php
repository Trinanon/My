@extends('layouts.app')

@section('title', 'Profile')
@section('content')
<header class="page-header"><p>Account</p><h1>Profile</h1></header>
<form class="panel" method="post" action="{{ route('profile.update') }}">
    @csrf
    @method('put')
    <label for="username">Username</label>
    <input id="username" name="username" value="{{ old('username', auth()->user()->username) }}" minlength="3" maxlength="50" required>
    <label for="password">New password (leave blank to keep current)</label>
    <input id="password" name="password" type="password" minlength="6" autocomplete="new-password">
    <label for="password_confirmation">Confirm new password</label>
    <input id="password_confirmation" name="password_confirmation" type="password" minlength="6" autocomplete="new-password">
    <button class="button" type="submit">Save Profile</button>
</form>
@endsection
