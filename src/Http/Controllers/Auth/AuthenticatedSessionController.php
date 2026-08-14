<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Controllers\Auth;

use Deyvo\Auth\Support\AuthAuditLogger;
use Deyvo\Auth\Support\MfaManager;
use Deyvo\Auth\Support\RendersAuthViews;
use Deyvo\Auth\Support\UserModelResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class AuthenticatedSessionController extends Controller
{
    use RendersAuthViews;

    public function __construct(
        private AuthAuditLogger $audit,
        private MfaManager $mfa,
        private UserModelResolver $users,
    ) {
    }

    public function create(): View
    {
        return $this->authView('deyvo-auth::auth.login', [
            'identifier' => $this->users->identifierColumn(),
        ], 'Inloggen');
    }

    public function store(Request $request): RedirectResponse
    {
        $identifierColumn = $this->users->identifierColumn();

        $credentials = $request->validate([
            $identifierColumn => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $identifier = (string) $credentials[$identifierColumn];
        $key = $this->throttleKey($request, $identifier);
        $limit = config('deyvo-auth.rate_limits.login', []);
        $maxAttempts = max(1, (int) ($limit['max_attempts'] ?? 5));

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $this->audit->record('auth.account_throttled', null, [
                'identifier_hash' => $this->audit->identifierHash($identifier),
                'reason' => 'login_rate_limit',
            ]);

            throw ValidationException::withMessages([
                $identifierColumn => __('auth.throttle', [
                    'seconds' => RateLimiter::availableIn($key),
                    'minutes' => ceil(RateLimiter::availableIn($key) / 60),
                ]),
            ]);
        }

        if (! Auth::guard((string) config('deyvo-auth.guard', 'web'))->attempt([
            $identifierColumn => $identifier,
            'password' => (string) $credentials['password'],
        ], (bool) $request->boolean('remember'))) {
            RateLimiter::hit($key, max(1, (int) ($limit['decay_seconds'] ?? 60)));
            $this->audit->record('auth.login_failed', null, [
                'identifier_hash' => $this->audit->identifierHash($identifier),
            ]);

            throw ValidationException::withMessages([
                $identifierColumn => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('deyvo_auth.session_created_at', time());
        $request->session()->put('deyvo_auth.session_last_activity_at', time());

        $user = $request->user((string) config('deyvo-auth.guard', 'web'));
        $this->audit->record('auth.login_success', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null);

        if ($user !== null && $this->mfa->userHasMfa($user)) {
            $request->session()->put('deyvo_auth.mfa_pending', true);

            return redirect()->route('deyvo.auth.mfa.challenge.show');
        }

        return redirect()->intended((string) config('deyvo-auth.redirects.after_login', '/dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $guardName = (string) config('deyvo-auth.guard', 'web');
        $user = $request->user($guardName);

        $this->audit->record('auth.logout', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null);

        Auth::guard($guardName)->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect((string) config('deyvo-auth.redirects.after_logout', '/'));
    }

    private function throttleKey(Request $request, string $identifier): string
    {
        return sha1(mb_strtolower(trim($identifier)).'|'.$request->ip());
    }
}
