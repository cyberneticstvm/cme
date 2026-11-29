<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPasswordTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const string SIMPLE_PASSWORD = 'abc';

    public function test_guests_cannot_view_or_submit_the_password_form(): void
    {
        $this->get(route('admin.password.edit'))->assertRedirectToRoute('admin.login');
        $this->put(route('admin.password.update'), $this->passwordForm())->assertRedirectToRoute('admin.login');
    }

    public function test_admin_can_reach_the_password_form_from_the_dashboard(): void
    {
        $this->signInAsAdmin();

        $this->get(route('admin.dashboard'))->assertOk()->assertSee(route('admin.password.edit'));
        $this->get(route('admin.password.edit'))->assertOk()
            ->assertSee(['placeholder="Enter your current password"', 'placeholder="Enter your new password"'], false)
            ->assertDontSee(self::ADMIN_PASSWORD);
    }

    public function test_a_simple_password_replaces_the_hash_and_signs_out_the_admin(): void
    {
        $this->signInAsAdmin();
        $otherAdminId = $this->createAdmin('other-admin');

        $this->put(route('admin.password.update'), $this->passwordForm(['username' => 'other-admin']))
            ->assertRedirectToRoute('admin.login')
            ->assertSessionHas('status', 'Password changed. Sign in with your new password.')
            ->assertSessionMissing('admin_last_activity');

        $this->assertGuest('admin');
        $this->assertTrue(Hash::check(self::SIMPLE_PASSWORD, DB::table('admins')->where('username', self::ADMIN_USERNAME)->value('password')));
        $this->assertTrue(Hash::check(self::ADMIN_PASSWORD, DB::table('admins')->where('id', $otherAdminId)->value('password')));

        Auth::forgetGuards();
        $this->post(route('admin.login.store'), ['username' => self::ADMIN_USERNAME, 'password' => self::ADMIN_PASSWORD])
            ->assertSessionHasErrors('username');
        $this->post(route('admin.login.store'), ['username' => self::ADMIN_USERNAME, 'password' => self::SIMPLE_PASSWORD])
            ->assertRedirectToRoute('admin.dashboard');
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_wrong_current_password_is_rejected_without_flashing_passwords(): void
    {
        $this->signInAsAdmin();

        $this->from(route('admin.password.edit'))
            ->put(route('admin.password.update'), $this->passwordForm(['current_password' => 'incorrect']))
            ->assertRedirectToRoute('admin.password.edit')
            ->assertSessionHasErrors(['current_password' => 'The current password is incorrect.'])
            ->assertSessionMissingInput('current_password')
            ->assertSessionMissingInput('password');

        $this->assertTrue(Hash::check(self::ADMIN_PASSWORD, DB::table('admins')->where('username', self::ADMIN_USERNAME)->value('password')));
    }

    public function test_an_empty_password_cannot_replace_the_existing_password(): void
    {
        $this->signInAsAdmin();

        $this->put(route('admin.password.update'), $this->passwordForm(['password' => '']))
            ->assertSessionHasErrors(['password' => 'The new password field is required.']);

        $this->assertTrue(Hash::check(self::ADMIN_PASSWORD, DB::table('admins')->where('username', self::ADMIN_USERNAME)->value('password')));
    }

    public function test_new_password_cannot_exceed_the_hashing_byte_limit(): void
    {
        $this->signInAsAdmin();
        $password = str_repeat('é', 37);

        $this->put(route('admin.password.update'), $this->passwordForm(['password' => $password]))
            ->assertSessionHasErrors(['password' => 'The new password must be at most 72 bytes and cannot contain a null character.']);
    }

    public function test_admin_password_change_attempts_are_rate_limited(): void
    {
        $this->signInAsAdmin();
        $form = $this->passwordForm(['current_password' => 'incorrect']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->put(route('admin.password.update'), $form)->assertSessionHasErrors('current_password');
        }
        $this->put(route('admin.password.update'), $this->passwordForm())->assertTooManyRequests();
    }

    public function test_console_command_creates_a_database_login_with_a_simple_password(): void
    {
        $this->artisan('admin:set-password', ['username' => self::ADMIN_USERNAME])
            ->expectsQuestion('New password', self::SIMPLE_PASSWORD)
            ->assertSuccessful();

        $this->post(route('admin.login.store'), ['username' => self::ADMIN_USERNAME, 'password' => self::SIMPLE_PASSWORD])
            ->assertRedirectToRoute('admin.dashboard');
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function passwordForm(array $overrides = []): array
    {
        return array_replace([
            'current_password' => self::ADMIN_PASSWORD,
            'password' => self::SIMPLE_PASSWORD,
        ], $overrides);
    }
}
