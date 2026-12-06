@php
    $currentUser = auth()->user();
    $unreadCount = $currentUser->unreadNotifications->count();
    $recentNotifications = $currentUser->notifications()->latest()->limit(5)->get();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f5f7fb">
    <meta name="description" content="ThesisHub — capstone title vetting, adviser load balancing and department decisions.">

    <title>@yield('title', 'Dashboard') · ThesisHub</title>

    <link rel="icon" href="{{ asset('brand/favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('brand/favicon-32.png') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('brand/icon-180.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">

    {{-- Resolve the theme before first paint so the page never flashes. --}}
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
                    <button
                        type="button"
                        class="search-trigger"
                        data-command-open
                        aria-label="Search ThesisHub (Ctrl or Command + K)"
                    >
                        <x-icon name="search" :size="16" />
                        <span class="search-trigger__label">Search anything…</span>
                        <span class="search-trigger__key" aria-hidden="true">⌘K</span>
                    </button>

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

                    <div class="notification-pop">
                        <button
                            type="button"
                            class="icon-btn notification-bell {{ $unreadCount > 0 ? 'has-unread' : '' }}"
                            data-menu-trigger="notifications-menu"
                            aria-expanded="false"
                            aria-controls="notifications-menu"
                            aria-label="Notifications{{ $unreadCount > 0 ? ", {$unreadCount} unread" : '' }}"
                        >
                            <x-icon name="bell" :size="19" />
                            @if ($unreadCount > 0)
                                <span class="notification-badge" aria-live="polite">{{ $unreadCount }}</span>
                            @endif
                        </button>

                        <div class="menu-panel notification-panel" id="notifications-menu" data-menu hidden>
                            <div class="notification-panel__head">
                                <h3>Notifications</h3>
                                <div class="spacer"></div>
                                @if ($unreadCount > 0)
                                    <form method="POST" action="{{ route('notifications.read-all') }}">
                                        @csrf
                                        <button type="submit" class="btn btn--quiet btn--sm">Mark all read</button>
                                    </form>
                                @endif
                            </div>

                            <div class="notification-panel__list">
                                @forelse ($recentNotifications as $notification)
                                    <a class="notification-mini" href="{{ $notification->data['url'] ?? route('notifications.index') }}">
                                        <span class="notification-mini__icon" aria-hidden="true">
                                            @if (str_contains($notification->type, 'Comment'))
                                                <x-icon name="message-square" :size="15" />
                                            @elseif (str_contains($notification->type, 'Assigned'))
                                                <x-icon name="user-plus" :size="15" />
                                            @elseif (str_contains($notification->type, 'Revision'))
                                                <x-icon name="alert-triangle" :size="15" />
                                            @else
                                                <x-icon name="bell" :size="15" />
                                            @endif
                                        </span>
                                        <span>
                                            <span class="notification-mini__title">{{ \Illuminate\Support\Str::limit(strip_tags($notification->data['title'] ?? 'Notification'), 84) }}</span>
                                            <span class="notification-mini__meta">{{ $notification->created_at->diffForHumans() }}{{ $notification->read_at ? '' : ' · unread' }}</span>
                                        </span>
                                    </a>
                                @empty
                                    <div class="empty" style="padding: 26px 16px;">
                                        <h3 style="font-size: 13px;">You are all caught up</h3>
                                        <p style="font-size: 12px; margin: 0;">New reviews, comments and decisions appear here.</p>
                                    </div>
                                @endforelse
                            </div>

                            <div class="notification-panel__foot">
                                <a class="btn btn--ghost btn--block btn--sm" href="{{ route('notifications.index') }}">View all notifications</a>
                            </div>
                        </div>
                    </div>

                    <div class="user-menu">
                        <button
                            type="button"
                            class="user-menu__trigger"
                            data-menu-trigger="user-menu-panel"
                            aria-expanded="false"
                            aria-controls="user-menu-panel"
                            aria-label="Account menu"
                        >
                            <span class="avatar" aria-hidden="true">{{ $currentUser->initials() }}</span>
                            <x-icon name="chevron-down" :size="14" class="user-menu__chev" />
                        </button>

                        <div class="menu-panel" id="user-menu-panel" data-menu hidden>
                            <div class="menu-panel__head">
                                <div class="menu-panel__name">{{ $currentUser->name }}</div>
                                <div class="menu-panel__meta">{{ $currentUser->email }}</div>
                                <div class="menu-panel__meta" style="margin-top: 5px;">
                                    <span class="badge badge--plain badge--info">{{ $currentUser->role->label() }}</span>
                                </div>
                            </div>

                            <a class="menu-item" href="{{ route('notifications.index') }}">
                                <x-icon name="bell" :size="16" />
                                Notifications
                                @if ($unreadCount > 0)
                                    <span class="spacer"></span>
                                    <span class="badge badge--plain badge--info badge--sm">{{ $unreadCount }}</span>
                                @endif
                            </a>

                            <a class="menu-item" href="{{ route('dashboard') }}">
                                <x-icon name="dashboard" :size="16" />
                                Dashboard
                            </a>

                            <div class="menu-sep"></div>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="menu-item menu-item--danger">
                                    <x-icon name="logout" :size="16" />
                                    Sign out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="content" id="main">
                @include('partials.flash')
                @yield('content')
            </main>
        </div>
    </div>

    @include('partials.command-palette')

    @stack('scripts')
</body>
</html>
