<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Controllers\Auth;

use Deyvo\Auth\Support\AuthAuditLogger;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class VerifyEmailController extends Controller
{
    public function __construct(
        private AuthAuditLogger $audit,
    ) {
    }

    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user((string) config('deyvo-auth.guard', 'web'));
        abort_unless($user instanceof MustVerifyEmail, 403);
        abort_unless(hash_equals((string) $request->route('id'), (string) $user->getAuthIdentifier()), 403);
        abort_unless(hash_equals((string) $request->route('hash'), sha1($user->getEmailForVerification())), 403);

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
            $this->audit->record('auth.email_verified', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null);
        }

        return redirect((string) config('deyvo-auth.redirects.after_login', '/dashboard'));
    }
}
