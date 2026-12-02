@extends('layouts.account')

@section('title', 'Account security')

@section('content')
    @php($user = auth()->user())
    @php($enabled = $user->hasEnabledTwoFactorAuthentication())

    <h2>Two-factor authentication</h2>

    @if ($enabled)
        <p class="account-note" role="status">Enabled. You’ll need your authenticator or a recovery code the next time you sign in.</p>
        <details class="account-note" @if (in_array(session('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true)) open @endif>
            <summary>View recovery codes</summary>
            <p class="account-note">Save these codes somewhere private. Each code works once. Generating new codes invalidates the previous set.</p>
            <ul class="recovery-codes">
                @foreach ($user->recoveryCodes() as $code)
                    <li><code>{{ $code }}</code></li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                @csrf
                <button class="button secondary">Generate new recovery codes</button>
            </form>
        </details>
    @elseif ($user->two_factor_secret)
        <p class="account-note">Scan this QR code with your authenticator app, then enter the six-digit code to finish setup.</p>
        <div class="authenticator-qr" role="img" aria-label="Authenticator setup QR code">
            {!! $user->twoFactorQrCodeSvg() !!}
        </div>
        <details>
            <summary>Enter the setup key manually</summary>
            <p class="setup-key"><code>{{ \Laravel\Fortify\Fortify::currentEncrypter()->decrypt($user->two_factor_secret) }}</code></p>
        </details>
        <form class="account-form" method="POST" action="{{ route('two-factor.confirm') }}">
            @csrf
            <label for="code">Authenticator code</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                pattern="[0-9]{6}" maxlength="6" required>
            @error('code', 'confirmTwoFactorAuthentication')
                <p class="form-errors" role="alert">{{ $message }}</p>
            @enderror
            <button class="button">Confirm and enable</button>
        </form>
    @else
        <p class="account-note">Add an authenticator app to protect your account with a code at sign-in.</p>
        <form method="POST" action="{{ route('two-factor.enable') }}">
            @csrf
            <button class="button">Enable two-factor authentication</button>
        </form>
    @endif

    @if ($user->two_factor_secret)
        <form class="account-note" method="POST" action="{{ route('two-factor.disable') }}">
            @csrf
            @method('DELETE')
            <button class="button secondary">{{ $enabled ? 'Disable two-factor authentication' : 'Cancel setup' }}</button>
        </form>
    @endif
@endsection

