<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Controllers\Auth;

use Deyvo\Auth\Models\MfaFactor;
use Deyvo\Auth\Support\AuthAuditLogger;
use Deyvo\Auth\Support\MfaManager;
use Deyvo\Auth\Support\QrCodeRenderer;
use Deyvo\Auth\Support\RendersAuthViews;
use Deyvo\Auth\Support\RecoveryCodeManager;
use Deyvo\Auth\Support\Totp;
use Deyvo\Auth\Support\UserModelResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class TotpSetupController extends Controller
{
    use RendersAuthViews;

    public function __construct(
        private AuthAuditLogger $audit,
        private MfaManager $mfa,
        private RecoveryCodeManager $recoveryCodes,
        private QrCodeRenderer $qrCodes,
        private Totp $totp,
        private UserModelResolver $users,
    ) {
    }

    public function show(Request $request): View
    {
        abort_unless(config('deyvo-auth.mfa.enabled', true), 404);

        $user = $request->user((string) config('deyvo-auth.guard', 'web'));
        abort_if($user === null, 403);

        $secret = (string) $request->session()->get('deyvo_auth.pending_totp_secret', '');

        if ($secret === '') {
            $secret = $this->totp->generateSecret();
            $request->session()->put('deyvo_auth.pending_totp_secret', $secret);
        }

        $totpUri = $this->totp->uri(
            (string) config('deyvo-auth.mfa.issuer', config('app.name', 'Deyvo')),
            $this->users->identifierValue($user) ?? $this->users->label($user),
            $secret,
        );

        return $this->authView('deyvo-auth::auth.mfa-setup', [
            'alreadyEnabled' => $this->mfa->userHasMfa($user),
            'qrCode' => $this->qrCodes->svg($totpUri),
            'secret' => $secret,
        ], 'MFA instellen');
    }

    public function store(Request $request): View|RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $user = $request->user((string) config('deyvo-auth.guard', 'web'));
        abort_if($user === null, 403);

        $secret = (string) $request->session()->get('deyvo_auth.pending_totp_secret', '');

        if ($secret === '' || ! $this->totp->verify($secret, (string) $request->input('code'))) {
            $this->audit->record('auth.mfa_challenge_failed', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null, [
                'context' => 'setup',
            ]);

            throw ValidationException::withMessages([
                'code' => 'De code is ongeldig.',
            ]);
        }

        MfaFactor::query()->updateOrCreate([
            'user_type' => $this->users->userType($user),
            'user_id' => $this->users->userId($user),
            'type' => 'totp',
        ], [
            'name' => 'Authenticator app',
            'secret' => $secret,
            'enabled_at' => now(),
            'last_used_at' => now(),
        ]);

        $codes = $this->recoveryCodes->regenerate($user);
        $this->mfa->markChallengePassed($request, $user);
        $request->session()->forget('deyvo_auth.pending_totp_secret');
        $this->audit->record('auth.mfa_enabled', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null, [
            'method' => 'totp',
        ]);

        return $this->authView('deyvo-auth::auth.recovery-codes-created', [
            'codes' => $codes,
        ], 'Recovery codes');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
            'code' => ['required', 'string'],
        ]);

        $user = $request->user((string) config('deyvo-auth.guard', 'web'));
        abort_if($user === null, 403);

        if ((int) $request->session()->get('auth.password_confirmed_at', 0) < time() - 10800) {
            return redirect()->route('password.confirm');
        }

        if (! Hash::check((string) $request->input('password'), $user->getAuthPassword())) {
            throw ValidationException::withMessages(['password' => __('auth.password')]);
        }

        $factor = $this->mfa->activeTotpFactor($user);
        $code = (string) $request->input('code');
        $validCode = $factor !== null && $factor->secret !== null && $this->totp->verify((string) $factor->secret, $code);

        if (! $validCode && ! $this->recoveryCodes->verify($user, $code)) {
            throw ValidationException::withMessages(['code' => 'De code is ongeldig.']);
        }

        $this->mfa->factors($user)->delete();
        $this->recoveryCodes->codes($user)->delete();
        $this->mfa->forgetChallenge($request, $user);
        $this->audit->record('auth.mfa_disabled', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null);

        return redirect()->route('deyvo.auth.dashboard.security.show')->with('status', 'MFA is uitgeschakeld.');
    }
}
