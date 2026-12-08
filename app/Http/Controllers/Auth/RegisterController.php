<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class RegisterController
{
    public function show(): RedirectResponse
    {
        return redirect()->route('login', ['register' => '1']);
    }

    public function store(Request $request): RedirectResponse
    {
        // Canonicalise the address before validating it: a student typing
        // "Name@School.edu" must not fail, and the domain check must not be
        // case-sensitive.
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $allowedDomains = array_map(
            static fn (string $domain): string => strtolower(trim($domain)),
            config('thesishub.registration.allowed_email_domains', []),
        );

        $emailRules = ['required', 'string', 'email', 'max:255', 'unique:users,email'];

        if ($allowedDomains !== []) {
            $emailRules[] = function (string $attribute, mixed $value, Closure $fail) use ($allowedDomains): void {
                $domain = strtolower((string) substr((string) strrchr((string) $value, '@'), 1));

                if (! in_array($domain, $allowedDomains, true)) {
                    $fail('Registration is limited to department email addresses.');
                }
            };
        }

        $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => $emailRules,
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', 'string', 'in:student'],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => Role::Student,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('status', 'Welcome to ThesisHub! Your account has been created.');
    }
}
