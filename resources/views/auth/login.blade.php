@extends('layouts.guest')

@section('title', 'Sign in')

@push('styles')
<style nonce="{{ $cspNonce }}">
.auth__form-wrapper {
    position: relative;
    display: grid;
    width: 100%;
    max-width: 420px;
    margin: 0 auto;
    overflow: hidden;
}
.auth__form {
    grid-area: 1 / 1;
    align-self: start;
    width: 100%;
    max-width: 420px;
    transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.3s ease;
    opacity: 1;
    visibility: visible;
}
.auth__form--register {
    transform: translateX(100%);
    opacity: 0;
    visibility: hidden;
}
.auth__form.active {
    transform: translateX(0);
    opacity: 1;
    visibility: visible;
}
.auth__form.inactive {
    transform: translateX(-100%);
    opacity: 0;
    visibility: hidden;
}
.auth__switch {
    text-align: center;
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid var(--line);
}
.auth__switch p {
    font-size: 14.5px;
    color: var(--ink-3);
    margin: 0;
}
.auth__switch a {
    color: var(--brand-600);
    font-weight: 600;
    text-decoration: none;
    transition: color 0.15s ease;
}
.auth__switch a:hover {
    color: var(--brand-700);
    text-decoration: underline;
}
.password-field {
    position: relative;
}
.password-toggle {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: none;
    border: none;
    cursor: pointer;
    color: var(--ink-4);
    border-radius: 8px;
    transition: color 0.15s ease, background 0.15s ease;
}
.password-toggle:hover {
    color: var(--ink-2);
    background: var(--surface-3);
}
.password-toggle:focus-visible {
    outline: 2px solid var(--brand-500);
    outline-offset: 2px;
}
.password-field .input {
    padding-right: 52px;
}
.auth__statement-sub {
    display: block;
    margin-top: 8px;
    font-size: 16px;
    line-height: 1.45;
    font-weight: 500;
    letter-spacing: -.01em;
    color: #9fb6cf;
}
.auth__flow {
    grid-column: 1 / -1;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 9px;
    margin-top: 0;
    padding-top: 16px;
    border-top: 1px solid rgba(255, 255, 255, 0.14);
    font-family: var(--mono);
    font-size: 10.5px;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}
.auth__flow-label {
    color: #6f87a5;
}
.auth__flow-steps {
    display: flex;
    align-items: baseline;
    flex-wrap: nowrap;
    gap: 6px;
    color: #cfdced;
}
.auth__flow-steps span[aria-hidden] {
    color: #5d7593;
}
</style>
@endpush

@section('content')
<div class="auth">
    <section class="auth__brand">
        <div class="auth__top">
            <img src="{{ asset('brand/logo-white.png') }}" alt="ThesisHub" width="208" height="39">
            <span class="auth__meta">ITPE 130 · WST2</span>
        </div>

        <div class="auth__statement">
            <div class="auth__lead">
                <span class="eyebrow" style="color: #7fb0ff;">BSIT Capstone Program</span>
                <h2>
                    Your research starts here.
                    <span class="auth__statement-sub">Screened before review.</span>
                </h2>
                <p>
                    Every title is matched against the department archive.
                </p>
            </div>

            <figure class="auth__specimen" aria-label="Example duplicate screening result">
                <figcaption class="auth__specimen-head">
                    <span class="auth__specimen-label">Screening specimen</span>
                    <span class="auth__specimen-live"><i aria-hidden="true"></i>live</span>
                </figcaption>

                <div class="auth__specimen-row">
                    <span class="auth__specimen-k">Incoming</span>
                    <span class="auth__specimen-title">Campus Shuttle Route Board</span>
                </div>

                <div class="auth__specimen-row">
                    <span class="auth__specimen-k">Closest archive match</span>
                    <span class="auth__specimen-title">Campus Shuttle Route Information System</span>
                </div>

                <div class="auth__meter" role="img" aria-label="Similarity 0.82, above the 0.70 block threshold">
                    <span class="auth__meter-track">
                        <span class="auth__meter-fill"></span>
                        <span class="auth__meter-threshold" aria-hidden="true"></span>
                    </span>
                    <span class="auth__meter-score">0.82</span>
                    <span class="auth__meter-verdict">Block</span>
                </div>

                <div class="auth__specimen-foot">
                    <span>Jaccard · Trigram · Keyword</span>
                    <span>Block ≥ 0.70 · Warn ≥ 0.45</span>
                </div>
            </figure>

            <div class="auth__flow" aria-label="Proposal lifecycle">
                <span class="auth__flow-label">Lifecycle</span>
                <span class="auth__flow-steps">
                    <span>Draft</span>
                    <span aria-hidden="true">→</span>
                    <span>Submitted</span>
                    <span aria-hidden="true">→</span>
                    <span>Review</span>
                    <span aria-hidden="true">→</span>
                    <span>Decision</span>
                </span>
            </div>
        </div>

        <div class="auth__foot">
            Bachelor of Science in Information Technology · Demonstration instance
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

        <div class="auth__form-wrapper">
            <!-- Login Form -->
            <div class="auth__form auth__form--login {{ !request()->has('register') ? 'active' : 'inactive' }}" id="loginForm">
                @include('partials.flash')

                <form method="POST" action="{{ route('login') }}" novalidate data-validate>
                    @csrf

                    <div class="eyebrow">Welcome back</div>
                    <h1>Sign in to ThesisHub</h1>
                    <p class="lede">Use the department account issued to you.</p>

                    <div class="field">
                        <label class="field__label" for="email">Email address</label>
                        <input
                            class="input @error('email') input--error @enderror"
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="name@thesishub.test"
                            @error('email') aria-invalid="true" @enderror
                            aria-describedby="{{ $errors->has('email') ? 'email-error' : 'email-hint' }}"
                        >
                        @error('email')
                            <p id="email-error" class="text-danger text-sm mt-1" role="alert">{{ $message }}</p>
                        @else
                            <p id="email-hint" class="text-sm text-muted mt-1">Your university email address</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="field__label" for="password">Password</label>
                        <div class="password-field">
                            <input
                                class="input @error('password') input--error @enderror"
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Your password"
                                @error('password') aria-invalid="true" @enderror
                                aria-describedby="password-hint"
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
                        <p id="password-hint" class="text-sm text-muted mt-1">Case sensitive</p>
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

                <div class="auth__switch">
                    <p>
                        Don't have an account?
                        <a href="#" class="text-brand-600 hover:text-brand-700 font-medium" data-switch="register">Create one</a>
                    </p>
                </div>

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

            <!-- Register Form -->
            <div class="auth__form auth__form--register {{ request()->has('register') ? 'active' : 'inactive' }}" id="registerForm">
                @include('partials.flash')

                <form method="POST" action="{{ route('register') }}" novalidate data-validate>
                    @csrf

                    <div class="eyebrow">Create account</div>
                    <h1>Join ThesisHub</h1>
                    <p class="lede">Sign up as a student to start your capstone journey.</p>

                    <div class="field">
                        <label class="field__label" for="reg_name">Full name</label>
                        <input
                            class="input @error('name') input--error @enderror"
                            id="reg_name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            required
                            autofocus
                            autocomplete="name"
                            placeholder="Juan Dela Cruz"
                            @error('name') aria-invalid="true" @enderror
                            aria-describedby="{{ $errors->has('name') ? 'reg-name-error' : 'reg-name-hint' }}"
                        >
                        @error('name')
                            <p id="reg-name-error" class="text-danger text-sm mt-1" role="alert">{{ $message }}</p>
                        @else
                            <p id="reg-name-hint" class="text-sm text-muted mt-1">As it appears on university records</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="field__label" for="reg_email">Email address</label>
                        <input
                            class="input @error('email') input--error @enderror"
                            id="reg_email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autocomplete="email"
                            placeholder="name@thesishub.test"
                            @error('email') aria-invalid="true" @enderror
                            aria-describedby="{{ $errors->has('email') ? 'reg-email-error' : 'reg-email-hint' }}"
                        >
                        @error('email')
                            <p id="reg-email-error" class="text-danger text-sm mt-1" role="alert">{{ $message }}</p>
                        @else
                            <p id="reg-email-hint" class="text-sm text-muted mt-1">Your university email address</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="field__label" for="reg_password">Password</label>
                        <div class="password-field">
                            <input
                                class="input @error('password') input--error @enderror"
                                id="reg_password"
                                name="password"
                                type="password"
                                required
                                minlength="8"
                                data-minlength="8"
                                autocomplete="new-password"
                                placeholder="Create a strong password"
                                @error('password') aria-invalid="true" @enderror
                                aria-describedby="reg-password-hint"
                            >
                            <button
                                type="button"
                                class="password-toggle"
                                data-password-toggle="reg_password"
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
                        <p id="reg-password-hint" class="text-sm text-muted mt-1">At least 8 characters with mixed case, numbers &amp; symbols</p>
                    </div>

                    <div class="field">
                        <label class="field__label" for="reg_password_confirmation">Confirm password</label>
                        <div class="password-field">
                            <input
                                class="input @error('password_confirmation') input--error @enderror"
                                id="reg_password_confirmation"
                                name="password_confirmation"
                                type="password"
                                required
                                data-match="reg_password"
                                autocomplete="new-password"
                                placeholder="Confirm your password"
                                @error('password_confirmation') aria-invalid="true" @enderror
                                aria-describedby="reg-confirm-hint"
                            >
                        </div>
                        @error('password_confirmation')
                            <p class="text-danger text-sm mt-1" role="alert">{{ $message }}</p>
                        @else
                            <p id="reg-confirm-hint" class="text-sm text-muted mt-1">Must match the password above</p>
                        @enderror
                    </div>

                    <input type="hidden" name="role" value="student">

                    <button class="btn btn--block mt-3" type="submit">
                        Create account
                        <x-icon name="arrow-right" :size="15" />
                    </button>
                </form>

                <div class="auth__switch">
                    <p>
                        Already have an account?
                        <a href="#" class="text-brand-600 hover:text-brand-700 font-medium" data-switch="login">Sign in</a>
                    </p>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');

    // Switch between forms
    document.querySelectorAll('[data-switch]').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const target = link.dataset.switch;
            
            if (target === 'register') {
                loginForm.classList.remove('active');
                loginForm.classList.add('inactive');
                registerForm.classList.remove('inactive');
                registerForm.classList.add('active');
                // Focus first input
                setTimeout(() => document.getElementById('reg_name')?.focus(), 400);
            } else {
                registerForm.classList.remove('active');
                registerForm.classList.add('inactive');
                loginForm.classList.remove('inactive');
                loginForm.classList.add('active');
                // Focus first input
                setTimeout(() => document.getElementById('email')?.focus(), 400);
            }
        });
    });

    // Demo account fill for both forms
    document.querySelectorAll('.auth__demo-fill').forEach(btn => {
        btn.addEventListener('click', () => {
            const email = btn.dataset.demoEmail;
            document.getElementById('email').value = email;
            document.getElementById('password').value = 'password';
            if (document.getElementById('reg_email')) {
                document.getElementById('reg_email').value = email;
            }
            if (document.getElementById('reg_password')) {
                document.getElementById('reg_password').value = 'password';
                if (document.getElementById('reg_password_confirmation')) {
                    document.getElementById('reg_password_confirmation').value = 'password';
                }
            }
            // Switch to login form if currently on register
            if (registerForm.classList.contains('active')) {
                document.querySelector('[data-switch="login"]')?.click();
            }
        });
    });

    // Handle URL hash for direct register access
    if (window.location.hash === '#register') {
        document.querySelector('[data-switch="register"]')?.click();
    }
});
</script>
@endpush