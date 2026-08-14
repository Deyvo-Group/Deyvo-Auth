<?php

declare(strict_types=1);

namespace Deyvo\Auth\Tests;

use Deyvo\Auth\Models\MfaFactor;
use Deyvo\Auth\Models\RecoveryCode;
use Deyvo\Auth\Support\PasswordPolicy;
use Deyvo\Auth\Support\Totp;
use Deyvo\Auth\Tests\Fixtures\TestAuditLogger;
use Deyvo\Auth\Tests\Fixtures\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

final class AuthPackageTest extends TestCase
{
    public function test_login_success_regenerates_session_and_records_audit_event(): void
    {
        $user = $this->user();

        $this->post('/auth/login', [
            'email' => $user->email,
            'password' => 'correct horse battery',
        ])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('deyvo_auth.session_created_at');

        $this->assertAuthenticatedAs($user);
        self::assertSame('auth.login_success', TestAuditLogger::$records[0]['event']);
    }

    public function test_login_failure_is_generic_and_throttled(): void
    {
        config()->set('deyvo-auth.rate_limits.login.max_attempts', 1);
        RateLimiter::clear(sha1('missing@example.test|127.0.0.1'));

        $this->from('/auth/login')->post('/auth/login', [
            'email' => 'missing@example.test',
            'password' => 'wrong-password',
        ])->assertRedirect('/auth/login')->assertSessionHasErrors('email');

        $this->from('/auth/login')->post('/auth/login', [
            'email' => 'missing@example.test',
            'password' => 'wrong-password',
        ])->assertRedirect('/auth/login')->assertSessionHasErrors('email');

        $this->assertGuest();
        self::assertContains('auth.login_failed', array_column(TestAuditLogger::$records, 'event'));
        self::assertContains('auth.account_throttled', array_column(TestAuditLogger::$records, 'event'));
    }

    public function test_password_reset_request_does_not_enumerate_users(): void
    {
        $response = $this->from('/auth/forgot-password')->post('/auth/forgot-password', [
            'email' => 'nobody@example.test',
        ]);

        $response->assertRedirect('/auth/forgot-password');
        $response->assertSessionHas('status', trans(\Illuminate\Support\Facades\Password::RESET_LINK_SENT));

        self::assertSame('auth.password_reset_requested', TestAuditLogger::$records[0]['event']);
        self::assertArrayHasKey('identifier_hash', TestAuditLogger::$records[0]['context']);
    }

    public function test_password_policy_matches_nist_style_defaults(): void
    {
        $policy = app(PasswordPolicy::class);

        self::assertNotSame([], $policy->errors('short'));
        self::assertNotSame([], $policy->errors('passwordpasswordpassword'));
        self::assertSame([], $policy->errors('lange wachtwoordzin met spaties'));
        self::assertSame([], $policy->errors('ñandú veilige wachtwoordzin'));
        self::assertNotSame([], $policy->errors(str_repeat('x', 129)));
        self::assertSame([], $policy->errors('achtplus', true));
    }

    public function test_mfa_setup_hashes_recovery_codes_and_challenge_accepts_totp(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        $setup = $this->get('/auth/mfa/setup')->assertOk();
        $secret = $setup->viewData('secret');
        $setup->assertSee('<svg', false)
            ->assertSee('QR-code voor authenticator-app')
            ->assertDontSee($secret, false)
            ->assertDontSee('otpauth://', false);
        $code = app(Totp::class)->code($secret, intdiv(time(), 30));

        $created = $this->post('/auth/mfa/setup', [
            'code' => $code,
        ])->assertOk();

        self::assertSame(1, MfaFactor::query()->count());
        self::assertSame(8, RecoveryCode::query()->count());
        self::assertStringNotContainsString($created->viewData('codes')[0], (string) DB::table('deyvo_auth_recovery_codes')->value('code_hash'));
        self::assertNotSame($secret, DB::table('deyvo_auth_mfa_factors')->value('secret'));

        $this->post('/auth/mfa/challenge', [
            'code' => app(Totp::class)->code($secret, intdiv(time(), 30)),
        ])->assertRedirect('/dashboard');

        self::assertContains('auth.mfa_enabled', array_column(TestAuditLogger::$records, 'event'));
        self::assertContains('auth.mfa_challenge_success', array_column(TestAuditLogger::$records, 'event'));
    }

    public function test_recovery_codes_are_single_use(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        $setup = $this->get('/auth/mfa/setup')->assertOk();
        $this->post('/auth/mfa/setup', [
            'code' => app(Totp::class)->code($setup->viewData('secret'), intdiv(time(), 30)),
        ])->assertOk();

        $code = $this->withSession(['auth.password_confirmed_at' => time()])
            ->post('/auth/mfa/recovery-codes')
            ->assertOk()
            ->viewData('codes')[0];

        $this->post('/auth/mfa/challenge', ['code' => $code])->assertRedirect('/dashboard');
        $this->from('/auth/mfa/challenge')->post('/auth/mfa/challenge', ['code' => $code])
            ->assertRedirect('/auth/mfa/challenge')
            ->assertSessionHasErrors('code');

        self::assertSame(1, RecoveryCode::query()->whereNotNull('used_at')->count());
    }

    public function test_dashboard_redirects_to_mfa_setup_when_required(): void
    {
        config()->set('deyvo-auth.mfa.required_for_dashboard', true);
        $user = $this->user();

        $this->actingAs($user)
            ->get('/dashboard/security')
            ->assertRedirect(route('deyvo.auth.mfa.setup.show'));
    }

    public function test_public_auth_views_use_standalone_layout_by_default(): void
    {
        $this->app['view']->addLocation(__DIR__.'/Fixtures/views');

        $this->get('/auth/login')
            ->assertOk()
            ->assertDontSee('Host website header')
            ->assertSee('Inloggen')
            ->assertDontSee('Host website footer');
    }

    public function test_public_auth_views_can_opt_into_host_layout(): void
    {
        config()->set('deyvo-auth.views.public_layout', 'layout.app');
        config()->set('deyvo-auth.views.public_layout_section', 'content');
        $this->app['view']->addLocation(__DIR__.'/Fixtures/views');

        $this->get('/auth/login')
            ->assertOk()
            ->assertSee('Host website header')
            ->assertSee('Inloggen')
            ->assertSee('Host website footer');
    }

    public function test_security_dashboard_renders_and_can_change_password(): void
    {
        $user = $this->user();

        $this->actingAs($user)
            ->get('/dashboard/security')
            ->assertOk()
            ->assertSee('Accountbeveiliging')
            ->assertSee('127.0.0.1')
            ->assertSee('Andere sessies intrekken');

        $this->actingAs($user)
            ->put('/dashboard/security/password', [
                'current_password' => 'correct horse battery',
                'password' => 'nieuw wachtwoord veilig',
                'password_confirmation' => 'nieuw wachtwoord veilig',
            ])
            ->assertRedirect();

        self::assertTrue(Hash::check('nieuw wachtwoord veilig', $user->fresh()->password));
        self::assertContains('auth.password_changed', array_column(TestAuditLogger::$records, 'event'));
    }

    public function test_security_dashboard_uses_core_layout_view_when_available(): void
    {
        $this->app['view']->addNamespace('deyvo', __DIR__.'/Fixtures/deyvo/views');
        $user = $this->user();

        $this->actingAs($user)
            ->get('/dashboard/security')
            ->assertOk()
            ->assertSee('data-core-dashboard-layout', false)
            ->assertSee('Accountbeveiliging');
    }

    public function test_expected_routes_are_registered(): void
    {
        self::assertTrue(Route::has('login'));
        self::assertTrue(Route::has('logout'));
        self::assertTrue(Route::has('password.request'));
        self::assertTrue(Route::has('verification.notice'));
        self::assertTrue(Route::has('deyvo.auth.mfa.challenge.show'));
        self::assertTrue(Route::has('deyvo.auth.dashboard.security.show'));
    }

    private function user(array $attributes = []): User
    {
        return User::query()->create([
            'name' => $attributes['name'] ?? 'Deyvo Admin',
            'email' => $attributes['email'] ?? 'admin@example.test',
            'email_verified_at' => $attributes['email_verified_at'] ?? now(),
            'password' => Hash::make($attributes['password'] ?? 'correct horse battery'),
        ]);
    }
}
