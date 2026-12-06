@extends('layouts.guest')

@section('title', 'Reset password')

@push('styles')
<style nonce="{{ $cspNonce }}">
.auth {
    display: grid;
    grid-template-columns: 1fr;
    min-height: 100vh;
    background: var(--surface-1);
}
@media (min-width: 900px) {
    .auth {
        grid-template-columns: 1.1fr 1fr;
        align-items: stretch;
    }
}
.auth__brand {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: clamp(40px, 6vw, 72px);
    background: linear-gradient(145deg, var(--brand-600) 0%, var(--brand-700) 100%);
    color: #fff;
    overflow: hidden;
}
.auth__brand::before {
    content: '';
    position: absolute;
    inset: 0;
    background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    opacity: 0.5;
}
.auth__brand > * {
    position: relative;
    z-index: 1;
}
.auth__brand img {
    filter: drop-shadow(0 4px 12px rgba(0,0,0,0.15));
}
.auth__statement h2 {
    font-size: clamp(28px, 4vw, 40px);
    font-weight: 700;
    line-height: 1.2;
    margin: 16px 0;
    letter-spacing: -0.02em;
}
.auth__statement p {
    font-size: 16px;
    line-height: 1.7;
    opacity: 0.9;
    max-width: 420px;
    margin-bottom: 28px;
}
.auth__points {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.auth__points li {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 15px;
    opacity: 0.95;
}
.auth__points li::before {
    content: '';
    width: 20px;
    height: 20px;
    flex-shrink: 0;
    background: rgba(255,255,255,0.15);
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.auth__points li::after {
    content: '✓';
    font-size: 12px;
    font-weight: 600;
    color: #fff;
    position: relative;
    left: -20px;
}
.auth__foot {
    font-size: 13px;
    opacity: 0.7;
    font-weight: 500;
}
.auth__panel {
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: clamp(40px, 5vw, 72px);
    background: var(--surface-1);
}
.auth__panel-tools {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 8px;
}
.auth__form {
    width: 100%;
    max-width: 420px;
    margin: 0 auto;
}
.auth__form .eyebrow {
    display: inline-block;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--brand-500);
    margin-bottom: 12px;
}
.auth__form h1 {
    font-size: clamp(28px, 3.5vw, 36px);
    font-weight: 700;
    color: var(--ink-1);
    margin: 0 0 8px;
    letter-spacing: -0.02em;
}
.auth__form .lede {
    color: var(--ink-3);
    font-size: 16px;
    line-height: 1.6;
    margin: 0 0 32px;
}
.field {
    margin-bottom: 20px;
}
.field__label {
    display: block;
    font-size: 13.5px;
    font-weight: 500;
    color: var(--ink-2);
    margin-bottom: 8px;
}
.input {
    width: 100%;
    height: 48px;
    padding: 0 16px;
    font-size: 15px;
    color: var(--ink-1);
    background: var(--surface-2);
    border: 1.5px solid var(--line);
    border-radius: 10px;
    transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
    outline: none;
}
.input::placeholder {
    color: var(--ink-4);
}
.input:hover {
    border-color: var(--line-strong);
}
.input:focus {
    border-color: var(--brand-500);
    box-shadow: 0 0 0 3px var(--brand-100);
    background: var(--surface-1);
}
.input--error {
    border-color: var(--danger-500);
}
.input--error:focus {
    box-shadow: 0 0 0 3px var(--danger-100);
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
.password-requirements {
    list-style: none;
    padding: 0;
    margin: 12px 0 0;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.password-requirements li {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12.5px;
    color: var(--ink-4);
    transition: color 0.15s ease;
}
.password-requirements li.met {
    color: var(--success-600);
}
.password-requirements li::before {
    content: '';
    width: 16px;
    height: 16px;
    flex-shrink: 0;
    border: 1.5px solid var(--line);
    border-radius: 4px;
    transition: all 0.15s ease;
}
.password-requirements li.met::before {
    background: var(--success-500);
    border-color: var(--success-500);
    background-image: url("data:image/svg+xml,%3Csvg width='12' height='12' viewBox='0 0 12 12' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M3 6L5.5 8.5L9 3.5' stroke='white' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
    background-position: center;
    background-repeat: no-repeat;
}
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    height: 48px;
    padding: 0 24px;
    font-size: 15px;
    font-weight: 600;
    border-radius: 10px;
    border: none;
    cursor: pointer;
    transition: all 0.15s ease;
    text-decoration: none;
}
.btn:focus-visible {
    outline: 2px solid var(--brand-500);
    outline-offset: 2px;
}
.btn--primary {
    background: var(--brand-600);
    color: #fff;
}
.btn--primary:hover {
    background: var(--brand-700);
}
.btn--block {
    width: 100%;
}
.btn--ghost {
    background: transparent;
    color: var(--ink-2);
}
.btn--ghost:hover {
    background: var(--surface-2);
    color: var(--ink-1);
}
.icon-btn {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--surface-2);
    border: 1px solid var(--line);
    border-radius: 10px;
    cursor: pointer;
    color: var(--ink-2);
    transition: all 0.15s ease;
}
.icon-btn:hover {
    background: var(--surface-3);
    color: var(--ink-1);
    border-color: var(--line-strong);
}
.icon-btn:focus-visible {
    outline: 2px solid var(--brand-500);
    outline-offset: 2px;
}
.flash {
    padding: 14px 16px;
    border-radius: 10px;
    margin-bottom: 24px;
    font-size: 14px;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    animation: slideDown 0.3s ease;
}
@keyframes slideDown {
    from { opacity: 0; transform: translateY(-8px); }
    to { opacity: 1; transform: translateY(0); }
}
.flash--success {
    background: var(--success-50);
    border: 1px solid var(--success-200);
    color: var(--success-700);
}
.flash--error {
    background: var(--danger-50);
    border: 1px solid var(--danger-200);
    color: var(--danger-700);
}
.auth__switch {
    font-size: 14.5px;
    color: var(--ink-3);
    text-align: center;
    margin-top: 24px;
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
</style>
@endpush

@section('content')
<div class="auth">
    <section class="auth__brand" aria-hidden="true">
        <img src="{{ asset('brand/logo-white.png') }}" alt="ThesisHub" width="208" height="39">

        <div class="auth__statement">
            <span class="eyebrow">Capstone management</span>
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
            <div class="eyebrow">Reset password</div>
            <h1>Create new password</h1>
            <p class="lede">Your new password must be different from previous ones.</p>

            @include('partials.flash')

            <form method="POST" action="{{ route('password.update') }}" novalidate>
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ $email }}">

                <div class="field">
                    <label class="field__label" for="password">New password</label>
                    <div class="password-field">
                        <input
                            class="input @error('password') input--error @enderror"
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="new-password"
                            placeholder="Create a strong password"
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
                    <p id="password-hint" class="text-sm text-muted mt-1">At least 8 characters with mixed case, numbers &amp; symbols</p>

                    <ul class="password-requirements" id="password-requirements" aria-live="polite">
                        <li data-req="length">At least 8 characters</li>
                        <li data-req="uppercase">One uppercase letter</li>
                        <li data-req="lowercase">One lowercase letter</li>
                        <li data-req="number">One number</li>
                        <li data-req="special">One special character</li>
                    </ul>
                </div>

                <div class="field">
                    <label class="field__label" for="password_confirmation">Confirm new password</label>
                    <div class="password-field">
                        <input
                            class="input @error('password_confirmation') input--error @enderror"
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            autocomplete="new-password"
                            placeholder="Confirm your password"
                            @error('password_confirmation') aria-invalid="true" @enderror
                            aria-describedby="confirm-hint"
                        >
                    </div>
                    @error('password_confirmation')
                        <p class="text-danger text-sm mt-1" role="alert">{{ $message }}</p>
                    @else
                        <p id="confirm-hint" class="text-sm text-muted mt-1">Must match the password above</p>
                    @enderror
                </div>

                <button class="btn btn--primary btn--block" type="submit">
                    Reset password
                    <x-icon name="arrow-right" :size="15" />
                </button>
            </form>

            <p class="auth__switch mt-4">
                <a href="{{ route('login') }}" class="text-primary font-medium">Back to sign in</a>
            </p>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
document.addEventListener('DOMContentLoaded', () => {
    const passwordInput = document.getElementById('password');
    const requirements = {
        length: /.{8,}/,
        uppercase: /[A-Z]/,
        lowercase: /[a-z]/,
        number: /[0-9]/,
        special: /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/
    };
    const reqElements = document.querySelectorAll('#password-requirements li');

    function updateRequirements() {
        const value = passwordInput.value;
        reqElements.forEach(li => {
            const req = li.dataset.req;
            if (requirements[req].test(value)) {
                li.classList.add('met');
            } else {
                li.classList.remove('met');
            }
        });
    }

    if (passwordInput) {
        passwordInput.addEventListener('input', updateRequirements);
        updateRequirements();
    }
});
</script>
@endpush