<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#073c73">

    <title>@yield('title', 'Dashboard') · ThesisHub</title>

    <link rel="icon" href="{{ asset('brand/favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('brand/favicon-32.png') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('brand/icon-180.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
    <a class="skip-link" href="#main">Skip to content</a>

    <div class="shell" data-collapsed="false">
        @include('partials.sidebar')

        <div class="main">
            <header class="topbar">
                <button
                    type="button"
                    class="mobile-toggle"
                    data-sidebar-toggle
                    aria-expanded="false"
                    aria-controls="sidebar"
                    aria-label="Open navigation"
                >
                    <x-icon name="menu" />
                </button>

                <div>
                    <div class="topbar__eyebrow">@yield('eyebrow', 'ThesisHub')</div>
                    <div class="topbar__title">@yield('title', 'Dashboard')</div>
                </div>

                <div class="topbar__spacer"></div>

                <div class="topbar__actions">
                    <a href="{{ route('notifications.index') }}" class="notification-bell {{ auth()->user()->unreadNotifications->count() > 0 ? 'has-unread' : '' }}" aria-label="Notifications">
                        <x-icon name="bell" :size="20" />
                        @if (auth()->user()->unreadNotifications->count() > 0)
                            <span class="notification-badge" aria-live="polite">{{ auth()->user()->unreadNotifications->count() }}</span>
                        @endif
                    </a>
                </div>

                <div class="user-chip">
                    <div class="user-chip__meta">
                        <div class="user-chip__name">{{ auth()->user()->name }}</div>
                        <div class="user-chip__role">{{ auth()->user()->role->label() }}</div>
                    </div>
                    <div class="avatar" aria-hidden="true">{{ auth()->user()->initials() }}</div>
                </div>
            </header>

            <main class="content" id="main">
                @include('partials.flash')
                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
