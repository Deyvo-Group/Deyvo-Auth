<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Controllers\Auth;

use Deyvo\Auth\Rules\StrongPassword;
use Deyvo\Auth\Support\AuthAuditLogger;
use Deyvo\Auth\Support\RendersAuthViews;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class NewPasswordController extends Controller
{
    use RendersAuthViews;

    public function __construct(
        private AuthAuditLogger $audit,
    ) {
    }

    public function create(Request $request): View
    {
        abort_unless(config('deyvo-auth.password_reset.enabled', true), 404);

        return $this->authView('deyvo-auth::auth.reset-password', [
            'request' => $request,
            'token' => $request->route('token'),
        ], 'Nieuw wachtwoord');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('deyvo-auth.password_reset.enabled', true), 404);

        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', new StrongPassword(false, [
                (string) $request->input('email', ''),
                (string) config('app.name', 'Deyvo'),
            ])],
        ]);

        $resetUser = null;
        $status = Password::broker((string) config('deyvo-auth.password_broker', 'users'))->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) use ($request, &$resetUser): void {
                $user->forceFill([
                    'password' => Hash::make((string) $request->input('password')),
                    'remember_token' => Str::random(60),
                ])->save();

                $resetUser = $user;
                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => trans($status),
            ]);
        }

        $this->audit->record('auth.password_reset_completed', $resetUser instanceof \Illuminate\Database\Eloquent\Model ? $resetUser : null);

        return redirect()->route('login')->with('status', trans($status));
    }
}
