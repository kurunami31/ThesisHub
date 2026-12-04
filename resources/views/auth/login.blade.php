@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <div class="auth">
        <section class="auth__brand">
            <img src="{{ asset('brand/logo-white.png') }}" alt="ThesisHub" width="250" height="47">

            <div class="auth__statement">
                <h2>Every capstone title, checked before it is written.</h2>
                <p>
                    ThesisHub compares each proposal against the department archive,
                    balances adviser loads, and records every decision against the
                    person who made it.
                </p>
            </div>

            <div class="auth__foot">
                College of Computer Studies · Capstone Management
            </div>
        </section>

        <section class="auth__panel">
            <div class="auth__form">
                <div class="eyebrow">Sign in</div>
                <h1>Welcome back</h1>
                <p class="lede">Use your department account to continue.</p>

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
                            @error('email') aria-invalid="true" @enderror
                        >
                    </div>

                    <div class="field">
                        <label class="field__label" for="password">Password</label>
                        <input
                            class="input"
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="current-password"
                        >
                    </div>

                    <label class="checkbox">
                        <input type="checkbox" name="remember" value="1">
                        <span>Keep me signed in on this device</span>
                    </label>

                    <button class="btn btn--block mt-3" type="submit">Sign in</button>
                </form>

                <div class="auth__demo">
                    <div><strong>Demo accounts</strong> — password <code>password</code></div>
                    <div class="mt-1">Chair <code>chair@thesishub.test</code></div>
                    <div>Adviser <code>ramon.villaflor@thesishub.test</code></div>
                    <div>Student <code>student151@thesishub.test</code></div>
                </div>
            </div>
        </section>
    </div>
@endsection
