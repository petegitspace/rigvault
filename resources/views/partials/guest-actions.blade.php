<a class="nav-sign-in" href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>Sign in</a>
<a class="nav-action" href="{{ route('register') }}" @if (request()->routeIs('register')) aria-current="page" @endif>Create account</a>
