@extends('layouts.account')

@section('title', 'Dashboard')

@section('content')
    <dl class="workspace-facts">
        <div><dt>Signed in as</dt><dd>{{ auth()->user()->email }}</dd></div>
        <div><dt>Two-factor authentication</dt><dd>{{ auth()->user()->hasEnabledTwoFactorAuthentication() ? 'Enabled' : 'Off' }}</dd></div>
    </dl>
@endsection

