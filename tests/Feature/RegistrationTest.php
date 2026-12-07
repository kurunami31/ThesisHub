<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'New Student',
            'email' => 'new.student@thesishub.test',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
            'role' => 'student',
        ], $overrides);
    }

    public function test_a_student_can_register_when_no_domain_restriction_is_set(): void
    {
        config()->set('thesishub.registration.allowed_email_domains', []);

        $this->post(route('register'), $this->payload())
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'new.student@thesishub.test', 'role' => 'student']);
    }

    public function test_registration_accepts_an_address_on_an_allowed_domain(): void
    {
        config()->set('thesishub.registration.allowed_email_domains', ['thesishub.test']);

        $this->post(route('register'), $this->payload())
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'new.student@thesishub.test']);
    }

    public function test_registration_rejects_an_address_outside_the_allowed_domains(): void
    {
        config()->set('thesishub.registration.allowed_email_domains', ['thesishub.test']);

        $this->from(route('login'))
            ->post(route('register'), $this->payload(['email' => 'new.student@gmail.com']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(0, User::query()->count());
    }

    public function test_the_domain_check_is_case_insensitive(): void
    {
        config()->set('thesishub.registration.allowed_email_domains', ['thesishub.test']);

        $this->post(route('register'), $this->payload(['email' => 'New.Student@ThesisHub.Test']))
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'new.student@thesishub.test']);
    }
}
