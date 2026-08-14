<?php

declare(strict_types=1);

namespace Deyvo\Auth\Providers;

use Deyvo\Auth\Http\Middleware\EnsureMfaChallengePassed;
use Deyvo\Auth\Http\Middleware\EnsureMfaIsConfigured;
use Deyvo\Auth\Http\Middleware\EnforceSessionTimeouts;
use Deyvo\Auth\Support\AuthAuditLogger;
use Deyvo\Auth\Support\MfaManager;
use Deyvo\Auth\Support\PasswordPolicy;
use Deyvo\Auth\Support\QrCodeRenderer;
use Deyvo\Auth\Support\RecoveryCodeManager;
use Deyvo\Auth\Support\Totp;
use Deyvo\Auth\Support\UserModelResolver;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

final class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeRecursiveConfigFrom(__DIR__.'/../../config/auth.php', 'deyvo-auth');

        $this->app->singleton(AuthAuditLogger::class);
        $this->app->singleton(MfaManager::class);
        $this->app->singleton(PasswordPolicy::class);
        $this->app->singleton(QrCodeRenderer::class);
        $this->app->singleton(RecoveryCodeManager::class);
        $this->app->singleton(Totp::class);
        $this->app->singleton(UserModelResolver::class);
    }

    public function boot(Router $router): void
    {
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'deyvo-auth');

        $this->app->booted(function () use ($router): void {
            $this->registerMiddleware($router);
            $this->registerCoreDashboardNavigation();
        });

        if (config('deyvo-auth.enabled', true)) {
            $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        }

        if (config('deyvo-auth.enabled', true) && config('deyvo-auth.routes.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../../routes/auth.php');
            $this->loadRoutesFrom(__DIR__.'/../../routes/dashboard.php');
        }

        $this->publishes([
            __DIR__.'/../../config/auth.php' => config_path('deyvo-auth.php'),
        ], 'deyvo-auth-config');

        $this->publishes([
            __DIR__.'/../../resources/views' => resource_path('views/vendor/deyvo-auth'),
        ], 'deyvo-auth-views');

        $this->publishes([
            __DIR__.'/../../database/migrations' => database_path('migrations'),
        ], 'deyvo-auth-migrations');
    }

    private function registerMiddleware(Router $router): void
    {
        $router->aliasMiddleware('deyvo.auth.session', EnforceSessionTimeouts::class);
        $router->aliasMiddleware('deyvo.auth.mfa.configured', EnsureMfaIsConfigured::class);
        $router->aliasMiddleware('deyvo.auth.mfa.required', EnsureMfaChallengePassed::class);
    }

    private function registerCoreDashboardNavigation(): void
    {
        $manager = \Deyvo\Core\Dashboard\DashboardManager::class;

        if (! class_exists($manager) || ! $this->app->bound($manager) || ! config('deyvo-auth.dashboard.enabled', true)) {
            return;
        }

        $this->app->make($manager)->registerNavigation(
            'Beveiliging',
            'deyvo.auth.dashboard.security.show',
            'deyvo.auth.dashboard.*',
            38,
        );
    }

    private function mergeRecursiveConfigFrom(string $path, string $key): void
    {
        $defaults = require $path;
        $configured = $this->app['config']->get($key, []);

        $this->app['config']->set(
            $key,
            $this->mergeConfig($defaults, is_array($configured) ? $configured : []),
        );
    }

    /**
     * @param array<string, mixed> $defaults
     * @param array<string, mixed> $configured
     * @return array<string, mixed>
     */
    private function mergeConfig(array $defaults, array $configured): array
    {
        foreach ($configured as $key => $value) {
            if (
                is_array($value)
                && isset($defaults[$key])
                && is_array($defaults[$key])
                && ! array_is_list($value)
                && ! array_is_list($defaults[$key])
            ) {
                $defaults[$key] = $this->mergeConfig($defaults[$key], $value);

                continue;
            }

            $defaults[$key] = $value;
        }

        return $defaults;
    }
}
