@extends('layouts.app')

@section('title', 'Forgot Password?')
@section('content')
<header class="page-header">
    <p>Account recovery</p>
    <h1>Forgot Password?</h1>
</header>
<section class="panel">
    <p>Please contact the site owner to reset your password.</p>
    <a class="button secondary" href="{{ route('login') }}">Back to Log In</a>
</section>
@endsection
