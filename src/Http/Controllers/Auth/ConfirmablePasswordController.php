<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Controllers\Auth;

use Deyvo\Auth\Support\AuthAuditLogger;
use Deyvo\Auth\Support\RendersAuthViews;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class ConfirmablePasswordController extends Controller
{
    use RendersAuthViews;

    public function __construct(
        private AuthAuditLogger $audit,
    ) {
    }

    public function show(): View
    {
        return $this->authView('deyvo-auth::auth.confirm-password', [], 'Wachtwoord bevestigen');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        $user = $request->user((string) config('deyvo-auth.guard', 'web'));

        if ($user === null || ! Hash::check((string) $request->input('password'), $user->getAuthPassword())) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        $request->session()->put('auth.password_confirmed_at', time());
        $this->audit->record('auth.password_confirmed', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null);

        return redirect()->intended((string) config('deyvo-auth.redirects.after_password_confirm', '/dashboard/security'));
    }
}
