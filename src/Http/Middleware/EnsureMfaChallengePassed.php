<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Middleware;

use Closure;
use Deyvo\Auth\Support\MfaManager;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureMfaChallengePassed
{
    public function __construct(
        private MfaManager $mfa,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user((string) config('deyvo-auth.guard', 'web'));

        if ($user === null || $request->routeIs('deyvo.auth.mfa.*')) {
            return $next($request);
        }

        if ($this->mfa->setupRequired($user)) {
            return redirect()->route('deyvo.auth.mfa.setup.show');
        }

        if ($this->mfa->userRequiresChallenge($user, $this->isDashboardRequest($request)) && ! $this->mfa->challengePassed($request, $user)) {
            $request->session()->put('deyvo_auth.mfa_pending', true);

            return redirect()->route('deyvo.auth.mfa.challenge.show');
        }

        return $next($request);
    }

    private function isDashboardRequest(Request $request): bool
    {
        $path = trim((string) config('deyvo-auth.dashboard.path', 'dashboard'), '/');

        return $path !== '' && ($request->is($path) || $request->is($path.'/*'));
    }
}
