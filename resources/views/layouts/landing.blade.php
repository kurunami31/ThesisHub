<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f5f7fb">
    <meta name="description" content="ThesisHub checks capstone titles against the department archive, balances adviser load, and records every decision.">

    <title>@yield('title', 'Capstone title vetting') · ThesisHub</title>

    <link rel="icon" href="{{ asset('brand/favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('brand/favicon-32.png') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('brand/icon-180.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">

    <script nonce="{{ $cspNonce }}">
        (function () {
            try {
                var stored = window.localStorage.getItem('thesishub.theme');
                var cookieTheme = @json($themePreference ?? null);
                var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.dataset.theme = stored || cookieTheme || (prefersDark ? 'dark' : 'light');
            } catch (error) {
                document.documentElement.dataset.theme = @json($themePreference ?? 'light');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/css/landing.css', 'resources/js/app.js', 'resources/js/landing.js'])
</head>
<body class="landing">
    <a class="skip-link" href="#main">Skip to content</a>

    <header class="landing-nav" data-landing-nav>
        <div class="landing-nav__inner">
            <a class="landing-nav__brand" href="{{ route('landing') }}" aria-label="ThesisHub home">
                <img class="brand-logo brand-logo--light" src="{{ asset('brand/logo.png') }}" alt="ThesisHub" width="168" height="31">
                <img class="brand-logo brand-logo--dark" src="{{ asset('brand/logo-white.png') }}" alt="ThesisHub" width="168" height="31">
            </a>

            <nav class="landing-nav__menu" data-nav-menu data-open="false" aria-label="Page sections">
                <a href="#system">Why it works</a>
                <a href="#workflow">How it works</a>
                <a href="#algorithms">Screening</a>
                @auth
                    <a class="landing-nav__auth" href="{{ route('dashboard') }}">Open dashboard</a>
                @else
                    <a class="landing-nav__auth" href="{{ route('login') }}">Sign in</a>
                @endauth
            </nav>

            <div class="landing-nav__actions">
                <button
                    type="button"
                    class="icon-btn"
                    data-theme-toggle
                    aria-label="Switch colour theme"
                    title="Switch colour theme"
                >
                    <svg class="theme-toggle__sun" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
                    </svg>
                    <svg class="theme-toggle__moon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
                    </svg>
                </button>

                @auth
                    <a class="btn btn--sm" href="{{ route('dashboard') }}">Open dashboard</a>
                @else
                    <a class="btn btn--sm" href="{{ route('login') }}">Sign in</a>
                @endauth

                <button
                    type="button"
                    class="landing-nav__toggle"
                    data-nav-toggle
                    aria-expanded="false"
                    aria-label="Toggle navigation"
                >
                    <x-icon name="menu" />
                </button>
            </div>
        </div>
    </header>

    <main id="main">
        @yield('content')
    </main>

    <footer class="landing-footer">
        <div class="landing-footer__inner">
            <div class="landing-footer__brand">
                <img class="brand-logo brand-logo--light" src="{{ asset('brand/logo.png') }}" alt="ThesisHub" width="128" height="24">
                <img class="brand-logo brand-logo--dark" src="{{ asset('brand/logo-white.png') }}" alt="ThesisHub" width="128" height="24">
                <span class="landing-footer__meta">Capstone title vetting and adviser load balancing.</span>
            </div>
            <div class="spacer"></div>
            <div class="landing-footer__meta">Bachelor Of Science in Information Technology · Demonstration data</div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
