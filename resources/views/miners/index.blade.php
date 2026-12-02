@extends('layouts.account')

@push('styles')
    <link rel="stylesheet" href="{{ asset('rigvault-miners.css').'?v='.filemtime(public_path('rigvault-miners.css')) }}">
@endpush

@section('title', 'Miners')

@section('page-actions')
    <a class="button" href="{{ route('miners.create') }}">Add a miner</a>
@endsection

@section('content')
    @if ($miners->total() === 0)
        <p>Your inventory is empty. Add a miner to save its location and pool configuration.</p>
    @else
        <div class="inventory-list">
            @foreach ($miners as $miner)
                <a class="inventory-row" href="{{ route('miners.show', $miner) }}">
                    <span><strong>{{ $miner->name }}</strong><span>{{ $miner->ip_address }}</span></span>
                    <span><span class="inventory-label">Pool</span><span>{{ $miner->pool_url }}</span></span>
                    <span><span class="inventory-label">Worker</span><span>{{ $miner->worker_name }}</span></span>
                </a>
            @endforeach
        </div>
        @include('miners.pagination', ['paginator' => $miners, 'label' => 'Miner list pages'])
    @endif
@endsection
