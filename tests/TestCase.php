<?php

declare(strict_types=1);

namespace Deyvo\Auth\Tests;

use Deyvo\Auth\Providers\AuthServiceProvider;
use Deyvo\Auth\Tests\Fixtures\TestAuditLogger;
use Deyvo\Auth\Tests\Fixtures\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:MTIzNDU2Nzg5MDEyMzQ1Njc4OTAxMjM0NTY3ODkwMTI=');
        $app['config']->set('app.name', 'Deyvo');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('session.driver', 'array');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('auth.defaults.guard', 'web');
        $app['config']->set('auth.defaults.passwords', 'users');
        $app['config']->set('auth.guards.web', [
            'driver' => 'session',
            'provider' => 'users',
        ]);
        $app['config']->set('auth.providers.users', [
            'driver' => 'eloquent',
            'model' => User::class,
        ]);
        $app['config']->set('auth.passwords.users', [
            'provider' => 'users',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ]);
        $app['config']->set('deyvo-auth.user_model', User::class);
        $app['config']->set('deyvo-auth.redirects.after_login', '/dashboard');
        $app['config']->set('deyvo-auth.redirects.after_register', '/dashboard');
        $app['config']->set('deyvo-auth.dashboard.path', 'dashboard');
        $app['config']->set('deyvo-auth.dashboard.middleware', ['web', 'auth', 'deyvo.auth.session', 'deyvo.auth.mfa.required']);
        $app['config']->set('deyvo-auth.audit.logger', TestAuditLogger::class);
    }

    protected function defineDatabaseMigrations(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    protected function getPackageProviders($app): array
    {
        return [
            AuthServiceProvider::class,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        TestAuditLogger::reset();
        $this->app->instance(TestAuditLogger::class, new TestAuditLogger());
    }
}
