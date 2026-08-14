<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Middleware;

use Closure;
use Deyvo\Auth\Support\MfaManager;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureMfaIsConfigured
{
    public function __construct(
        private MfaManager $mfa,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user((string) config('deyvo-auth.guard', 'web'));

        if ($user !== null && $this->mfa->setupRequired($user) && ! $request->routeIs('deyvo.auth.mfa.setup.*')) {
            return redirect()->route('deyvo.auth.mfa.setup.show');
        }

        return $next($request);
    }
}
