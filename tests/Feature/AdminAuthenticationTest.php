<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['admin.session_timeout' => 30]);
    }

    public function test_login_page_is_branded_private_and_never_exposes_the_configured_password(): void
    {
        $this->createAdmin();

        $this->get(route('admin.login'))->assertOk()->assertSeeText('Welcome back.')
            ->assertDontSee('Simple-Test#42')->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('X-Frame-Options', 'DENY')->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    }

    public function test_valid_database_credentials_start_an_admin_session_and_rotate_the_session_id(): void
    {
        $this->createAdmin();
        $this->get(route('admin.login'));
        $before = session()->getId();

        $this->post(route('admin.login.store'), ['username' => 'event-admin', 'password' => 'Simple-Test#42'])
            ->assertRedirectToRoute('admin.dashboard')->assertSessionHasNoErrors()->assertSessionHas('admin_last_activity');

        $this->assertAuthenticated('admin');
        $this->assertNotSame($before, session()->getId());
        $this->assertGuest('web');
        $this->get(route('admin.dashboard'))->assertOk()->assertSeeText('Your delegate community');
    }

    public function test_invalid_credentials_show_a_generic_error_and_do_not_flash_the_password(): void
    {
        $this->from(route('admin.login'))->post(route('admin.login.store'), ['username' => 'wrong-user', 'password' => 'wrong-password'])
            ->assertRedirectToRoute('admin.login')->assertSessionHasErrors(['username' => 'The username or password is incorrect.'])
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest('admin');
    }

    public function test_environment_credentials_cannot_authenticate_without_a_database_account(): void
    {
        $this->get(route('admin.login'))->assertSeeText('Administrator access is awaiting configuration.');
        config(['admin.username' => self::ADMIN_USERNAME, 'admin.password' => self::ADMIN_PASSWORD]);

        $this->post(route('admin.login.store'), ['username' => self::ADMIN_USERNAME, 'password' => self::ADMIN_PASSWORD])->assertSessionHasErrors('username');

        $this->assertGuest('admin');
    }

    public function test_migration_imports_existing_credentials_as_a_password_hash(): void
    {
        config([
            'admin.username' => self::ADMIN_USERNAME,
            'admin.password' => self::ADMIN_PASSWORD,
            'database.connections.admin_migration_test' => config('database.connections.sqlite'),
        ]);

        DB::usingConnection('admin_migration_test', function (): void {
            $migration = require database_path('migrations/2026_11_29_053545_create_admins_table.php');
            $migration->up();

            $password = DB::table('admins')->where('username', self::ADMIN_USERNAME)->value('password');
            $this->assertTrue(Hash::check(self::ADMIN_PASSWORD, $password));
        });
    }

    public function test_malformed_username_input_returns_a_usable_login_page(): void
    {
        $this->from(route('admin.login'))->post(route('admin.login.store'), ['username' => ['unexpected'], 'password' => 'wrong'])
            ->assertRedirectToRoute('admin.login')->assertSessionHasErrors('username');

        $this->get(route('admin.login'))->assertOk()->assertSeeText('Welcome back.');
        $this->assertGuest('admin');
    }

    public function test_login_attempts_are_rate_limited_with_a_branded_error(): void
    {
        $this->createAdmin();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('admin.login.store'), ['username' => 'event-admin', 'password' => 'wrong'])->assertSessionHasErrors('username');
        }

        $this->post(route('admin.login.store'), ['username' => 'event-admin', 'password' => 'Simple-Test#42'])
            ->assertTooManyRequests()->assertSeeText('Too many sign-in attempts.');

        $this->assertGuest('admin');
    }

    public function test_a_public_site_user_cannot_enter_the_admin_area(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.dashboard'))->assertRedirectToRoute('admin.login');
    }

    public function test_inactive_admin_sessions_expire(): void
    {
        $this->signInAsAdmin();
        $this->withSession(['admin_last_activity' => now()->subMinutes(31)->timestamp]);

        $this->get(route('admin.dashboard'))->assertRedirectToRoute('admin.login')->assertSessionHas('status', 'Your session expired. Please sign in again.');

        $this->assertGuest('admin');
    }

    public function test_legacy_admin_sessions_redirect_to_login_after_the_migration(): void
    {
        $this->withSession([
            Auth::guard('admin')->getName() => str_repeat('a', 64),
            'admin_last_activity' => now()->timestamp,
        ]);

        $this->get(route('admin.dashboard'))->assertRedirectToRoute('admin.login');
        $this->assertGuest('admin');
    }

    public function test_changing_the_database_password_invalidates_existing_sessions(): void
    {
        $this->signInAsAdmin();
        DB::table('admins')->where('username', self::ADMIN_USERNAME)->update(['password' => Hash::make('Replacement-Test#52')]);
        Auth::forgetGuards();

        $this->get(route('admin.dashboard'))->assertRedirectToRoute('admin.login');

        $this->assertGuest('admin');
    }

    public function test_logout_invalidates_the_session_and_protected_access(): void
    {
        $this->createAdmin();
        $this->post(route('admin.login.store'), ['username' => 'event-admin', 'password' => 'Simple-Test#42'])->assertRedirectToRoute('admin.dashboard');

        $this->post(route('admin.logout'))->assertRedirectToRoute('admin.login')->assertSessionMissing('admin_last_activity');

        $this->assertGuest('admin');
        $this->get(route('admin.dashboard'))->assertRedirectToRoute('admin.login');
    }
}
