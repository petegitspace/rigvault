@extends('layouts.account')

@section('title', 'Profile')

@section('content')
    @if (session('status'))
        <p class="profile-status" role="status">{{ session('status') }}</p>
    @endif

    <div class="profile-identity">
        <x-avatar :user="auth()->user()" class="profile-avatar" />
        <div>
            <strong>{{ auth()->user()->name }}</strong>
            <p>{{ auth()->user()->email }}</p>
        </div>
    </div>

    <form class="account-form" method="POST" enctype="multipart/form-data" action="{{ route('account.avatar.update') }}">
        @csrf
        @method('PUT')
        <label for="avatar">Profile picture</label>
        <p id="avatar-format">JPEG or PNG. Up to 4 MB and 2,048 × 2,048 pixels.</p>
        <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png" aria-describedby="avatar-format" required>
        <button class="button">Save profile picture</button>
    </form>

    @if (auth()->user()->avatar_path)
        <form class="account-note" method="POST" action="{{ route('account.avatar.destroy') }}">
            @csrf
            @method('DELETE')
            <button class="button secondary">Remove picture</button>
        </form>
    @endif
@endsection
