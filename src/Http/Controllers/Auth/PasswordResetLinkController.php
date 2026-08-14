<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Controllers\Auth;

use Deyvo\Auth\Support\AuthAuditLogger;
use Deyvo\Auth\Support\RendersAuthViews;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class PasswordResetLinkController extends Controller
{
    use RendersAuthViews;

    public function __construct(
        private AuthAuditLogger $audit,
    ) {
    }

    public function create(): View
    {
        abort_unless(config('deyvo-auth.password_reset.enabled', true), 404);

        return $this->authView('deyvo-auth::auth.forgot-password', [], 'Wachtwoord resetten');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('deyvo-auth.password_reset.enabled', true), 404);

        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = (string) $request->input('email');
        $key = sha1(mb_strtolower(trim($email)).'|'.$request->ip());
        $limit = config('deyvo-auth.rate_limits.password_reset', []);
        $maxAttempts = max(1, (int) ($limit['max_attempts'] ?? 5));

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $this->audit->record('auth.account_throttled', null, [
                'identifier_hash' => $this->audit->identifierHash($email),
                'reason' => 'password_reset_rate_limit',
            ]);

            throw ValidationException::withMessages([
                'email' => __('auth.throttle', [
                    'seconds' => RateLimiter::availableIn($key),
                    'minutes' => ceil(RateLimiter::availableIn($key) / 60),
                ]),
            ]);
        }

        RateLimiter::hit($key, max(1, (int) ($limit['decay_seconds'] ?? 300)));
        Password::broker((string) config('deyvo-auth.password_broker', 'users'))->sendResetLink($request->only('email'));
        $this->audit->record('auth.password_reset_requested', null, [
            'identifier_hash' => $this->audit->identifierHash($email),
        ]);

        return back()->with('status', trans(Password::RESET_LINK_SENT));
    }
}
