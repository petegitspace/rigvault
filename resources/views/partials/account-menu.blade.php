<div class="account-links">
    <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>

    @if (Route::has('miners.index'))
        <a href="{{ route('miners.index') }}" @if (request()->routeIs('miners.*')) aria-current="page" @endif>Miners</a>
    @endif

    <details class="account-menu">
        <summary>
            @if (Route::has('account.profile'))
                <x-avatar :user="auth()->user()" />
            @endif
            <span>Account</span>
        </summary>
        <div class="account-menu-panel">
            <div class="account-menu-identity">
                <strong>{{ auth()->user()->name }}</strong>
                <span>{{ auth()->user()->email }}</span>
            </div>
            @if (Route::has('account.profile'))
                <a href="{{ route('account.profile') }}" @if (request()->routeIs('account.profile')) aria-current="page" @endif>Profile</a>
            @endif
            <a href="{{ route('account.security') }}" @if (request()->routeIs('account.security')) aria-current="page" @endif>Security settings</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Sign out</button>
            </form>
        </div>
    </details>
</div>
