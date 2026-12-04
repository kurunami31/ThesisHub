<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#04213f">
    <meta name="description" content="ThesisHub checks capstone titles against the department archive, balances adviser load, and records every decision.">

    <title>@yield('title', 'Capstone title vetting') · ThesisHub</title>

    <link rel="icon" href="{{ asset('brand/favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('brand/favicon-32.png') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('brand/icon-180.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">

    @vite(['resources/css/app.css', 'resources/css/landing.css', 'resources/js/landing.js'])
</head>
<body class="landing">
    <a class="skip-link" href="#main">Skip to content</a>

    <header class="landing-nav" data-landing-nav>
        <a class="landing-nav__brand" href="{{ route('landing') }}" aria-label="ThesisHub home">
            <img src="{{ asset('brand/logo-white.png') }}" alt="ThesisHub" width="172" height="33">
        </a>

        <button
            type="button"
            class="landing-nav__toggle"
            data-nav-toggle
            aria-expanded="false"
            aria-label="Toggle navigation"
        >
            <x-icon name="menu" />
        </button>

        <nav class="landing-nav__menu" data-nav-menu data-open="false" aria-label="Page sections">
            <a href="#system">The system</a>
            <a href="#workflow">Workflow</a>
            <a href="#algorithms">Algorithms</a>
            @auth
                <a class="btn btn--light btn--sm" href="{{ route('dashboard') }}">Open dashboard</a>
            @else
                <a class="btn btn--light btn--sm" href="{{ route('login') }}">Sign in</a>
            @endauth
        </nav>
    </header>

    <main id="main">
        @yield('content')
    </main>

    <footer class="landing-footer">
        <div class="landing-footer__inner">
            <img src="{{ asset('brand/logo.png') }}" alt="ThesisHub" width="128" height="24">
            <span>Capstone title vetting and adviser load balancing.</span>
            <div class="spacer"></div>
            <span>College of Computer Studies · Demonstration data</span>
        </div>
    </footer>
</body>
</html>
