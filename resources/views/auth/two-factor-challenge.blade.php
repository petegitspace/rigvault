@extends('layouts.account')

@section('title', 'Verify your sign-in')

@section('breadcrumb-parents')
    <li><a href="{{ route('login') }}">Sign in</a></li>
@endsection

@section('content')
    <p>Enter the six-digit code from your authenticator app.</p>
    <form class="account-form" method="POST" action="{{ route('two-factor.login.store') }}">
        @csrf
        <label for="code">Authenticator code</label>
        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
            pattern="[0-9]{6}" maxlength="6" required>
        <button class="button">Verify code</button>
    </form>
    <details class="account-note" @if ($errors->has('recovery_code')) open @endif>
        <summary>Use a recovery code</summary>
        <form class="account-form" method="POST" action="{{ route('two-factor.login.store') }}">
            @csrf
            <label for="recovery_code">Recovery code</label>
            <input id="recovery_code" name="recovery_code" type="text" autocomplete="off"
                autocapitalize="none" spellcheck="false" required>
            <button class="button secondary">Verify recovery code</button>
        </form>
    </details>
@endsection

