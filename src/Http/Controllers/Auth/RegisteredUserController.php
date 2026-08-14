<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Controllers\Auth;

use Deyvo\Auth\Rules\StrongPassword;
use Deyvo\Auth\Support\AuthAuditLogger;
use Deyvo\Auth\Support\RendersAuthViews;
use Deyvo\Auth\Support\UserModelResolver;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class RegisteredUserController extends Controller
{
    use RendersAuthViews;

    public function __construct(
        private AuthAuditLogger $audit,
        private UserModelResolver $users,
    ) {
    }

    public function create(): View
    {
        abort_unless(config('deyvo-auth.registration.enabled', false), 404);

        return $this->authView('deyvo-auth::auth.register', [], 'Registreren');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('deyvo-auth.registration.enabled', false), 404);

        $model = $this->users->modelClass();
        $identifierColumn = $this->users->identifierColumn();
        $table = (new $model())->getTable();

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            $identifierColumn => ['required', 'string', 'email', 'max:255', Rule::unique($table, $identifierColumn)],
            'password' => ['required', 'string', 'confirmed', new StrongPassword(false, [
                (string) config('app.name', 'Deyvo'),
                (string) $request->input('name', ''),
                (string) $request->input($identifierColumn, ''),
            ])],
        ]);

        $user = new $model();
        $user->forceFill([
            'name' => $validated['name'] ?? null,
            $identifierColumn => $validated[$identifierColumn],
            'password' => Hash::make((string) $validated['password']),
        ])->save();

        event(new Registered($user));

        Auth::guard((string) config('deyvo-auth.guard', 'web'))->login($user);
        $request->session()->regenerate();
        $this->audit->record('auth.registered', $user);

        return redirect((string) config('deyvo-auth.redirects.after_register', '/dashboard'));
    }
}
