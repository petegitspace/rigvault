<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Organize your mining machines, save Stratum pool settings, and review pool changes in RigVault.">
    <meta name="theme-color" content="#161a16">
    <title>RigVault — Mining fleet management</title>
    <link rel="stylesheet" href="{{ asset('rigvault.css').'?v='.filemtime(public_path('rigvault.css')) }}">
</head>
<body>
    <header class="masthead">
        <div class="wrap topbar @auth signed-in-topbar @endauth">
            <a class="brand" href="{{ url('/') }}" aria-current="page"><span class="mark" aria-hidden="true">▥</span>RigVault</a>
            @auth
                <nav aria-label="Account navigation">
                    @include('partials.account-menu')
                </nav>
            @else
                <nav aria-label="Main navigation">
                    <a href="#workflow">Features</a>
                    @include('partials.guest-actions')
                </nav>
            @endauth
        </div>
    </header>

    <main>
        <section class="intro" aria-labelledby="hero-title">
            <div class="wrap hero">
                <div class="hero-copy">
                    <p class="eyebrow">Mining fleet management</p>
                    <h1 id="hero-title">Every rig.<br><em>In view.</em></h1>
                    <p class="lede">Keep your miners, worker names, and saved pool settings in one inventory. Review what changed and when.</p>
                    <div class="hero-actions">
                        @auth
                            <a class="button" href="{{ route('miners.index') }}">Open my miners</a>
                        @else
                            <a class="button" href="{{ route('register') }}">Create an account</a>
                        @endauth
                        <a class="hero-preview-link" href="#fleet">See a sample fleet</a>
                    </div>
                </div>

                <figure class="fleet" id="fleet">
                    <figcaption>
                        <p class="eyebrow">Sample fleet</p>
                        <h2>Miner inventory</h2>
                    </figcaption>
                    <table aria-label="Example miner inventory">
                        <thead>
                            <tr><th scope="col">Miner</th><th scope="col">Worker name</th><th scope="col">Saved pool</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th scope="row">RV-014<small>192.0.2.14</small></th>
                                <td>north.rig14</td>
                                <td>pool-b.example<small>SSL · 443</small></td>
                            </tr>
                            <tr>
                                <th scope="row">RV-015<small>192.0.2.15</small></th>
                                <td>north.rig15</td>
                                <td>pool-a.example<small>TCP · 3333</small></td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="fleet-change">
                        <div class="fleet-change-heading">
                            <h3>Pool change history</h3>
                            <span>RV-014 · 09:42 UTC</span>
                        </div>
                        <dl>
                            <div><dt>Previous</dt><dd>stratum+tcp://pool-a.example:3333</dd></div>
                            <div><dt>Saved</dt><dd>stratum+ssl://pool-b.example:443</dd></div>
                        </dl>
                    </div>
                </figure>
            </div>
        </section>

        <section class="workflow" id="workflow" aria-labelledby="workflow-title">
            <div class="wrap workflow-grid">
                <h2 id="workflow-title">From miner setup<br> to pool history.</h2>
                <dl>
                    <div><dt>Build your inventory</dt><dd>Add a miner by name, IP address, worker name, and pool URL. Your inventory is visible to your account.</dd></div>
                    <div><dt>Review pool changes</dt><dd>Save Stratum TCP or SSL pool settings once two-factor authentication is enabled. Each change records the old and new URLs, who made it, and when.</dd></div>
                    <div><dt>Manage your account</dt><dd>Set a profile picture and use an authenticator app to protect sign-in. Save recovery codes in case you lose access to the app.</dd></div>
                </dl>
            </div>
        </section>
    </main>

    <footer><div class="wrap"><a class="brand" href="{{ url('/') }}">RigVault</a><a href="#fleet">Fleet preview</a></div></footer>
</body>
</html>
