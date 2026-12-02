@extends('layouts.account')

@section('title', 'Confirm your password')

@section('breadcrumb-parents')
    <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
@endsection

@section('content')
    <p>Enter your password to open your security settings.</p>
    <form class="account-form" method="POST" action="{{ route('password.confirm.store') }}">
        @csrf
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button class="button">Confirm password</button>
    </form>
@endsection

