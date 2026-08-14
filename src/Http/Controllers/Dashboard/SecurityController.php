<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Controllers\Dashboard;

use Deyvo\Auth\Models\AuthSession;
use Deyvo\Auth\Support\MfaManager;
use Deyvo\Auth\Support\RendersAuthViews;
use Deyvo\Auth\Support\RecoveryCodeManager;
use Deyvo\Auth\Support\UserModelResolver;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class SecurityController extends Controller
{
    use RendersAuthViews;

    public function __construct(
        private MfaManager $mfa,
        private RecoveryCodeManager $recoveryCodes,
        private UserModelResolver $users,
    ) {
    }

    public function __invoke(Request $request): View
    {
        $user = $request->user((string) config('deyvo-auth.guard', 'web'));
        abort_if($user === null, 403);

        return $this->dashboardView('deyvo-auth::dashboard.security.partials.content', [
            'mfaEnabled' => $this->mfa->userHasMfa($user),
            'mfaRequired' => $this->mfa->requiredForDashboard(),
            'recoveryCodesRemaining' => $this->recoveryCodes->remaining($user),
            'sessions' => AuthSession::query()
                ->where('user_type', $this->users->userType($user))
                ->where('user_id', $this->users->userId($user))
                ->latest('last_activity_at')
                ->get(),
        ], 'Accountbeveiliging');
    }
}
