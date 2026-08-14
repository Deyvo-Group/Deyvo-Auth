<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Controllers\Auth;

use Deyvo\Auth\Support\AuthAuditLogger;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class EmailVerificationNotificationController extends Controller
{
    public function __construct(
        private AuthAuditLogger $audit,
    ) {
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user((string) config('deyvo-auth.guard', 'web'));

        if ($user instanceof MustVerifyEmail && $user->hasVerifiedEmail()) {
            return redirect((string) config('deyvo-auth.redirects.after_login', '/dashboard'));
        }

        if ($user instanceof MustVerifyEmail) {
            $user->sendEmailVerificationNotification();
        }

        $this->audit->record('auth.email_verification_requested', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null);

        return back()->with('status', 'verification-link-sent');
    }
}
