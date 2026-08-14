<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Controllers\Auth;

use Deyvo\Auth\Support\AuthAuditLogger;
use Deyvo\Auth\Support\MfaManager;
use Deyvo\Auth\Support\RendersAuthViews;
use Deyvo\Auth\Support\RecoveryCodeManager;
use Deyvo\Auth\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class MfaChallengeController extends Controller
{
    use RendersAuthViews;

    public function __construct(
        private AuthAuditLogger $audit,
        private MfaManager $mfa,
        private RecoveryCodeManager $recoveryCodes,
        private Totp $totp,
    ) {
    }

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user((string) config('deyvo-auth.guard', 'web'));

        if ($user === null || ! config('deyvo-auth.mfa.enabled', true)) {
            return redirect()->route('login');
        }

        if ($this->mfa->setupRequired($user)) {
            return redirect()->route('deyvo.auth.mfa.setup.show');
        }

        if (! $this->mfa->userHasMfa($user)) {
            return redirect((string) config('deyvo-auth.redirects.after_login', '/dashboard'));
        }

        return $this->authView('deyvo-auth::auth.mfa-challenge', [], 'MFA challenge');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $user = $request->user((string) config('deyvo-auth.guard', 'web'));
        abort_if($user === null, 403);

        $key = sha1('mfa|'.$user->getAuthIdentifier().'|'.$request->ip());
        $limit = config('deyvo-auth.rate_limits.mfa_challenge', []);
        $maxAttempts = max(1, (int) ($limit['max_attempts'] ?? 5));

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $this->audit->record('auth.account_throttled', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null, [
                'reason' => 'mfa_challenge_rate_limit',
            ]);

            throw ValidationException::withMessages([
                'code' => __('auth.throttle', [
                    'seconds' => RateLimiter::availableIn($key),
                    'minutes' => ceil(RateLimiter::availableIn($key) / 60),
                ]),
            ]);
        }

        $factor = $this->mfa->activeTotpFactor($user);
        $code = (string) $request->input('code');

        if ($factor !== null && $factor->secret !== null && $this->totp->verify((string) $factor->secret, $code)) {
            $factor->forceFill(['last_used_at' => now()])->save();
            $this->mfa->markChallengePassed($request, $user);
            RateLimiter::clear($key);
            $this->audit->record('auth.mfa_challenge_success', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null, [
                'method' => 'totp',
            ]);

            return redirect()->intended((string) config('deyvo-auth.redirects.after_login', '/dashboard'));
        }

        if ($this->recoveryCodes->verify($user, $code)) {
            $this->mfa->markChallengePassed($request, $user);
            RateLimiter::clear($key);
            $this->audit->record('auth.recovery_code_used', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null);
            $this->audit->record('auth.mfa_challenge_success', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null, [
                'method' => 'recovery_code',
            ]);

            return redirect()->intended((string) config('deyvo-auth.redirects.after_login', '/dashboard'));
        }

        RateLimiter::hit($key, max(1, (int) ($limit['decay_seconds'] ?? 60)));
        $this->audit->record('auth.mfa_challenge_failed', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null);

        throw ValidationException::withMessages([
            'code' => 'De code is ongeldig.',
        ]);
    }
}
