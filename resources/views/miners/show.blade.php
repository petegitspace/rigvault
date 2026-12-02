@extends('layouts.account')

@push('styles')
    <link rel="stylesheet" href="{{ asset('rigvault-miners.css').'?v='.filemtime(public_path('rigvault-miners.css')) }}">
@endpush

@section('title', $miner->name)

@section('breadcrumb-parents')
    <li><a href="{{ route('miners.index') }}">Miners</a></li>
@endsection

@section('content')
    @if (session('status'))
        <p class="inventory-status" role="status">{{ session('status') }}</p>
    @endif

    <dl class="miner-facts">
        <div><dt>IP address</dt><dd>{{ $miner->ip_address }}</dd></div>
        <div><dt>Worker name</dt><dd>{{ $miner->worker_name }}</dd></div>
        <div><dt>Saved pool URL</dt><dd>{{ $miner->pool_url }}</dd></div>
    </dl>

    <section class="inventory-section" aria-labelledby="pool-title">
        <h2 id="pool-title">Change pool</h2>
        @if (auth()->user()->hasEnabledTwoFactorAuthentication())
            <form class="account-form pool-form" method="POST" action="{{ route('miners.pool.update', $miner) }}">
                @csrf
                @method('PATCH')
                <label for="pool_url">New pool URL</label>
                <p id="pool-format">Use <code>stratum+tcp://</code> or <code>stratum+ssl://</code> with a host and optional port.</p>
                <input id="pool_url" name="pool_url" value="{{ old('pool_url', $miner->pool_url) }}" maxlength="255"
                    inputmode="url" autocapitalize="none" spellcheck="false" aria-describedby="pool-format" required>
                <button class="button">Save pool URL</button>
            </form>
        @else
            <p class="account-note">Enable two-factor authentication in <a href="{{ route('account.security') }}">Security settings</a> to change the pool URL.</p>
        @endif
    </section>

    <section class="inventory-section" aria-labelledby="history-title">
        <h2 id="history-title">Pool change history</h2>
        @forelse ($poolChanges as $change)
            <article class="pool-change">
                <h3><time datetime="{{ $change->changed_at->utc()->toIso8601String() }}">{{ $change->changed_at->utc()->format('M j, Y · H:i:s') }} UTC</time></h3>
                <dl class="miner-facts">
                    <div><dt>Previous pool</dt><dd>{{ $change->old_pool_url }}</dd></div>
                    <div><dt>New pool</dt><dd>{{ $change->new_pool_url }}</dd></div>
                    <div><dt>Request IP</dt><dd>{{ $change->request_ip }}</dd></div>
                </dl>
            </article>
        @empty
            <p class="account-note">No pool changes yet.</p>
        @endforelse

        @include('miners.pagination', ['paginator' => $poolChanges, 'label' => 'Pool change history pages'])
    </section>
@endsection
