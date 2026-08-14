<?php

declare(strict_types=1);

namespace Deyvo\Auth\Tests;

use Illuminate\Support\Facades\Route;

final class RoutesDisabledTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('deyvo-auth.routes.enabled', false);
    }

    public function test_routes_can_be_disabled_from_config(): void
    {
        self::assertFalse(Route::has('login'));
        self::assertFalse(Route::has('deyvo.auth.dashboard.security.show'));
    }
}
