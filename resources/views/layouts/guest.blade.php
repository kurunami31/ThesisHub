<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f5f7fb">
    <meta name="description" content="Sign in to ThesisHub — capstone title vetting and adviser load balancing.">

    <title>@yield('title', 'Sign in') · ThesisHub</title>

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

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @vite(['resources/css/auth.css'])
    @stack('styles')
</head>
<body>
    @yield('content')
    @stack('scripts')
</body>
</html>
