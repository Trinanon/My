@extends('layouts.app')

@section('title', 'Save Your Recovery Code')
@section('content')
<header class="page-header">
    <p>Account recovery</p>
    <h1>Save Your Recovery Code</h1>
</header>
<section class="panel">
    @if($context === 'reset')
        <p>Your password has been reset. This new recovery code replaces the code you just used.</p>
    @else
        <p>Your account is ready. Save this recovery code somewhere safe.</p>
    @endif
    <label for="recovery-code">Recovery code</label>
    <input id="recovery-code" type="text" value="{{ $recoveryCode }}" readonly
        aria-label="Recovery code">
    <p>This code is shown only once. If you lose it, ask an admin to issue a replacement.</p>
    <a class="button secondary" href="{{ route('login') }}">Continue to Log In</a>
</section>
@endsection
