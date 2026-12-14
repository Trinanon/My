@extends('layouts.app')

@section('title', 'Settings')
@section('content')
<header class="page-header"><p>Preferences</p><h1>Settings</h1></header>
<form class="panel settings-form" method="post" action="{{ route('settings.update') }}">
    @csrf
    @method('put')
    <label class="check-row" for="dark_mode">
        <span>Dark mode</span>
        <span class="switch-control">
            <input class="switch-input" id="dark_mode" name="dark_mode" type="checkbox" value="1" @checked(old('dark_mode', auth()->user()->dark_mode))>
            <span class="switch-track" aria-hidden="true"></span>
        </span>
    </label>
</form>
<script src="{{ asset('js/settings.js') }}" defer></script>
@endsection
