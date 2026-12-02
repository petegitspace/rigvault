@extends('layouts.account')

@section('title', $registering ? 'Create account' : 'Sign in')

@section('content')
    <form class="account-form" method="POST" action="{{ route($registering ? 'register.store' : 'login.store') }}">
        @csrf
        @if ($registering)
            <label for="name">Name</label>
            <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="255" required>
        @endif

        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" maxlength="255" required>

        <label for="password">Password</label>
        <input id="password" name="password" type="password"
            autocomplete="{{ $registering ? 'new-password' : 'current-password' }}" required>

        @if ($registering)
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        @endif
        <button class="button">{{ $registering ? 'Create account' : 'Sign in' }}</button>
    </form>
    <p class="account-note">
        @if ($registering)
            Already registered? <a href="{{ route('login') }}">Sign in</a>
        @else
            New to RigVault? <a href="{{ route('register') }}">Create an account</a>
        @endif
    </p>
@endsection

