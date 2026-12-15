@extends('layouts.app')

@section('title', 'Forgot Password?')
@section('content')
<div class="recovery-page-layout">
    <header class="page-header recovery-page-header">
        <p>Account recovery</p>
        <h1>Forgot Password?</h1>
    </header>
    <form class="panel recovery-page-form" method="post" action="{{ route('password.reset') }}">
        @csrf
        <p>Enter your username and one-time recovery code to reset your password.</p>
        <label for="username">Username</label>
        <input id="username" name="username" type="text" value="{{ old('username') }}"
            maxlength="50" autocomplete="username" required>
        <label for="recovery_code">Recovery code</label>
        <input id="recovery_code" name="recovery_code" type="text" maxlength="64"
            autocomplete="off" autocapitalize="characters" spellcheck="false" required>
        <label for="new_password">New password</label>
        <input id="new_password" name="new_password" type="password" minlength="6"
            autocomplete="new-password" required>
        <label for="new_password_confirmation">Confirm new password</label>
        <input id="new_password_confirmation" name="new_password_confirmation" type="password"
            minlength="6" autocomplete="new-password" required>
        <button class="button" type="submit">Reset Password</button>
        <p class="recovery-code-help">If you do not have a recovery code, ask an admin to issue one.</p>
        <a class="button secondary recovery-back-button" href="{{ route('login') }}">Back to Log In</a>
    </form>
</div>
@endsection
