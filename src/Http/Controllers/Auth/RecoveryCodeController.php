<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Controllers\Auth;

use Deyvo\Auth\Support\AuthAuditLogger;
use Deyvo\Auth\Support\MfaManager;
use Deyvo\Auth\Support\RendersAuthViews;
use Deyvo\Auth\Support\RecoveryCodeManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class RecoveryCodeController extends Controller
{
    use RendersAuthViews;

    public function __construct(
        private AuthAuditLogger $audit,
        private MfaManager $mfa,
        private RecoveryCodeManager $recoveryCodes,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user((string) config('deyvo-auth.guard', 'web'));
        abort_if($user === null || ! $this->mfa->userHasMfa($user), 404);

        return $this->authView('deyvo-auth::auth.recovery-codes', [
            'remaining' => $this->recoveryCodes->remaining($user),
        ], 'Recovery codes');
    }

    public function store(Request $request): View|RedirectResponse
    {
        $user = $request->user((string) config('deyvo-auth.guard', 'web'));
        abort_if($user === null || ! $this->mfa->userHasMfa($user), 404);

        if ((int) $request->session()->get('auth.password_confirmed_at', 0) < time() - 10800) {
            return redirect()->route('password.confirm');
        }

        $codes = $this->recoveryCodes->regenerate($user);
        $this->audit->record('auth.recovery_codes_regenerated', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null);

        return $this->authView('deyvo-auth::auth.recovery-codes-created', [
            'codes' => $codes,
        ], 'Recovery codes');
    }
}
