@props(['user'])

<span {{ $attributes->class(['account-avatar']) }} aria-hidden="true">
    @if ($user->avatar_path)
        <img src="{{ route('account.avatar.show') }}" alt="">
    @else
        {{ $user->initials() }}
    @endif
</span>
