@extends('layouts.app')

@section('title', 'Edit Saved ID')
@section('content')
<header class="page-header">
    <p>Saved credentials</p>
    <h1>Edit Saved ID</h1>
    <p>Leave Name#Tag blank if you do not want to save one. Leave New Password blank to keep the current password.</p>
</header>
<form class="panel" method="post" action="{{ route('saved-ids.update', $credential) }}">
    @csrf
    @method('put')
    <label for="login_id">ID</label>
    <input id="login_id" name="login_id" type="text" value="{{ old('login_id', $credential->login_id) }}" maxlength="255" autocomplete="off" required>
    <label for="riot_id">Name#Tag (optional)</label>
    <input id="riot_id" name="riot_id" type="text" value="{{ old('riot_id', $credential->riot_id) }}" placeholder="e.g. Name#Tag" maxlength="41">
    <label for="password">New Password (optional)</label>
    <input id="password" name="password" type="password" maxlength="4096" autocomplete="new-password">
    <div class="form-actions">
        <button class="button" type="submit">Save Changes</button>
        <a href="{{ route('saved-ids.index') }}">Cancel</a>
    </div>
</form>
@endsection
