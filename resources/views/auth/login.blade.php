@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <div class="auth">
        <section class="auth__brand">
            <img src="{{ asset('brand/logo-white.png') }}" alt="ThesisHub" width="208" height="39">

            <div class="auth__statement">
                <span class="eyebrow" style="color: #7fb0ff;">Capstone management</span>
                <h2>Every title checked before it is written.</h2>
                <p>
                    ThesisHub compares proposals against the department archive, balances
                    adviser loads, and keeps every decision attached to the person who made it.
                </p>

                <ul class="auth__points">
                    <li>Duplicate screening before review</li>
                    <li>Adviser capacity that cannot be exceeded</li>
                    <li>An audit trail for every decision</li>
                </ul>
            </div>

            <div class="auth__foot">
                College of Computer Studies · Demonstration instance
            </div>
        </section>

        <section class="auth__panel">
            <div class="auth__panel-tools">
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
            </div>

            <div class="auth__form">
                <div class="eyebrow">Welcome back</div>
                <h1>Sign in to ThesisHub</h1>
                <p class="lede">Use the department account issued to you.</p>

                @include('partials.flash')

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="field">
                        <label class="field__label" for="email">Email address</label>
                        <input
                            class="input"
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="name@thesishub.test"
                            @error('email') aria-invalid="true" @enderror
                        >
                    </div>

                    <div class="field">
                        <label class="field__label" for="password">Password</label>
                        <div class="password-field">
                            <input
                                class="input"
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Your password"
                            >
                            <button
                                type="button"
                                class="password-toggle"
                                data-password-toggle="password"
                                aria-pressed="false"
                                aria-label="Show password"
                                title="Show password"
                            >
                                <svg class="pw-show" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg class="pw-hide" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94" />
                                    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19" />
                                    <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24" />
                                    <line x1="1" y1="1" x2="23" y2="23" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <label class="checkbox">
                        <input type="checkbox" name="remember" value="1">
                        <span>Keep me signed in on this device</span>
                    </label>

                    <button class="btn btn--block mt-3" type="submit">
                        Sign in
                        <x-icon name="arrow-right" :size="15" />
                    </button>
                </form>

                <div class="auth__demo">
                    <div class="auth__demo-head">
                        <x-icon name="spark" :size="14" />
                        Demo accounts · sign in with <code style="margin-left: 4px;">password</code>
                    </div>

                    <div class="auth__demo-row">
                        <span class="auth__demo-role">Chair</span>
                        <code>chair@thesishub.test</code>
                        <button type="button" class="auth__demo-fill" data-demo-email="chair@thesishub.test" aria-label="Fill the chair@thesishub.test demo account">Use</button>
                    </div>
                    <div class="auth__demo-row">
                        <span class="auth__demo-role">Adviser</span>
                        <code>ramon.villaflor@thesishub.test</code>
                        <button type="button" class="auth__demo-fill" data-demo-email="ramon.villaflor@thesishub.test" aria-label="Fill the ramon.villaflor@thesishub.test demo account">Use</button>
                    </div>
                    <div class="auth__demo-row">
                        <span class="auth__demo-role">Student</span>
                        <code>student151@thesishub.test</code>
                        <button type="button" class="auth__demo-fill" data-demo-email="student151@thesishub.test" aria-label="Fill the student151@thesishub.test demo account">Use</button>
                    </div>
                    <div class="auth__demo-row">
                        <span class="auth__demo-role">Admin</span>
                        <code>admin@thesishub.test</code>
                        <button type="button" class="auth__demo-fill" data-demo-email="admin@thesishub.test" aria-label="Fill the admin@thesishub.test demo account">Use</button>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
