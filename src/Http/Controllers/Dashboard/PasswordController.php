<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Controllers\Dashboard;

use Deyvo\Auth\Rules\StrongPassword;
use Deyvo\Auth\Support\AuthAuditLogger;
use Deyvo\Auth\Support\MfaManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class PasswordController extends Controller
{
    public function __construct(
        private AuthAuditLogger $audit,
        private MfaManager $mfa,
    ) {
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user((string) config('deyvo-auth.guard', 'web'));
        abort_if($user === null, 403);

        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', new StrongPassword($this->mfa->userHasMfa($user), [
                (string) $user->getAuthIdentifier(),
                (string) config('app.name', 'Deyvo'),
            ])],
        ]);

        if (! Hash::check((string) $request->input('current_password'), $user->getAuthPassword())) {
            throw ValidationException::withMessages(['current_password' => __('auth.password')]);
        }

        $user->forceFill([
            'password' => Hash::make((string) $request->input('password')),
        ])->save();

        $this->audit->record('auth.password_changed', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null);

        return back()->with('status', 'Wachtwoord bijgewerkt.');
    }
}
