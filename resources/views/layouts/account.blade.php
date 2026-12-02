<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#161a16">
    <title>@yield('title') — RigVault</title>
    <link rel="stylesheet" href="{{ asset('rigvault.css').'?v='.filemtime(public_path('rigvault.css')) }}">
    <link rel="stylesheet" href="{{ asset('rigvault-account.css').'?v='.filemtime(public_path('rigvault-account.css')) }}">
    @stack('styles')
</head>
<body class="workspace-layout">
    <header class="masthead">
        <div class="wrap topbar @auth signed-in-topbar @endauth">
            <a class="brand" href="{{ url('/') }}"><span class="mark" aria-hidden="true">▥</span>RigVault</a>
            @auth
                <nav aria-label="Account navigation">
                    @include('partials.account-menu')
                </nav>
            @else
                <nav aria-label="Main navigation">
                    @include('partials.guest-actions')
                </nav>
            @endauth
        </div>
    </header>
    <main class="workspace" aria-labelledby="page-title">
        <header class="workspace-header">
            <div class="wrap">
                <nav class="workspace-breadcrumbs" aria-label="Breadcrumb">
                    <ol>
                        <li><a href="{{ url('/') }}">Home</a></li>
                        @yield('breadcrumb-parents')
                        <li aria-current="page">@yield('title')</li>
                    </ol>
                </nav>
                <div class="workspace-titlebar">
                    <h1 id="page-title">@yield('title')</h1>
                    @yield('page-actions')
                </div>
            </div>
        </header>
        <div class="wrap workspace-content">
            @if ($errors->any())
                <ul class="form-errors" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            @yield('content')
        </div>
    </main>
</body>
</html>

