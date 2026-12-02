@extends('layouts.account')

@push('styles')
    <link rel="stylesheet" href="{{ asset('rigvault-miners.css').'?v='.filemtime(public_path('rigvault-miners.css')) }}">
@endpush

@section('title', 'Add a miner')

@section('breadcrumb-parents')
    <li><a href="{{ route('miners.index') }}">Miners</a></li>
@endsection

@section('content')
    <form class="account-form" method="POST" action="{{ route('miners.store') }}">
        @csrf
        <label for="name">Miner name</label>
        <input id="name" name="name" value="{{ old('name') }}" maxlength="255" required>

        <label for="ip_address">IP address</label>
        <input id="ip_address" name="ip_address" value="{{ old('ip_address') }}" maxlength="45"
            autocapitalize="none" spellcheck="false" required>

        <label for="pool_url">Pool URL</label>
        <p id="pool-format">Use <code>stratum+tcp://</code> or <code>stratum+ssl://</code> with a host and optional port.</p>
        <input id="pool_url" name="pool_url" value="{{ old('pool_url') }}" maxlength="255"
            inputmode="url" autocapitalize="none" spellcheck="false" aria-describedby="pool-format" required>

        <label for="worker_name">Worker name</label>
        <input id="worker_name" name="worker_name" value="{{ old('worker_name') }}" maxlength="255"
            autocapitalize="none" spellcheck="false" required>
        <button class="button">Add miner</button>
    </form>
@endsection
