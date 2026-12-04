<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function user(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Test User',
            'email' => 'test@thesishub.test',
            'password' => 'correct-horse-battery',
            'role' => 'student',
            'is_active' => true,
        ], $overrides));
    }

    public function test_the_landing_page_is_public(): void
    {
        $this->get('/')->assertOk()->assertSee('ThesisHub');
    }

    public function test_a_guest_is_sent_to_the_login_screen_from_the_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_the_login_screen_renders(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Welcome back');
    }

    public function test_a_valid_account_signs_in_and_reaches_the_dashboard(): void
    {
        $user = $this->user();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'correct-horse-battery',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_password_is_refused_without_saying_which_field_was_wrong(): void
    {
        $user = $this->user();

        $this->from(route('login'))
            ->post(route('login'), [
                'email' => $user->email,
                'password' => 'not-the-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_disabled_account_is_refused_with_the_same_message_as_a_wrong_password(): void
    {
        $user = $this->user(['is_active' => false]);

        $response = $this->from(route('login'))->post(route('login'), [
            'email' => $user->email,
            'password' => 'correct-horse-battery',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'These credentials do not match our records.',
        ]);

        $this->assertGuest();
    }

    public function test_repeated_failures_are_throttled_even_with_the_right_password(): void
    {
        $user = $this->user();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login'), [
                'email' => $user->email,
                'password' => 'wrong-'.$attempt,
            ]);
        }

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'correct-horse-battery',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_signing_out_clears_the_session(): void
    {
        $user = $this->user();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
