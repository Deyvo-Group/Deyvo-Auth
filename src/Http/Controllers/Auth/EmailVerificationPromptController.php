<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Controllers\Auth;

use Deyvo\Auth\Support\RendersAuthViews;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class EmailVerificationPromptController extends Controller
{
    use RendersAuthViews;

    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user((string) config('deyvo-auth.guard', 'web'));

        if ($user instanceof MustVerifyEmail && $user->hasVerifiedEmail()) {
            return redirect((string) config('deyvo-auth.redirects.after_login', '/dashboard'));
        }

        return $this->authView('deyvo-auth::auth.verify-email', [], 'E-mail veriferen');
    }
}
