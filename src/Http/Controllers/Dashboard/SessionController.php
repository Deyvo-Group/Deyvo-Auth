<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Controllers\Dashboard;

use Deyvo\Auth\Models\AuthSession;
use Deyvo\Auth\Support\AuthAuditLogger;
use Deyvo\Auth\Support\UserModelResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

final class SessionController extends Controller
{
    public function __construct(
        private AuthAuditLogger $audit,
        private UserModelResolver $users,
    ) {
    }

    public function destroy(Request $request, AuthSession $session): RedirectResponse
    {
        $user = $request->user((string) config('deyvo-auth.guard', 'web'));
        abort_if($user === null, 403);
        abort_unless($session->user_type === $this->users->userType($user) && $session->user_id === $this->users->userId($user), 404);

        $session->forceFill(['revoked_at' => now()])->save();
        $this->audit->record('auth.session_revoked', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null, [
            'session_record_id' => $session->id,
        ]);

        if ($session->session_hash === hash('sha256', (string) $request->session()->getId())) {
            Auth::guard((string) config('deyvo-auth.guard', 'web'))->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect((string) config('deyvo-auth.redirects.after_logout', '/'));
        }

        return back()->with('status', 'Sessie ingetrokken.');
    }

    public function revokeOther(Request $request): RedirectResponse
    {
        $user = $request->user((string) config('deyvo-auth.guard', 'web'));
        abort_if($user === null, 403);

        AuthSession::query()
            ->where('user_type', $this->users->userType($user))
            ->where('user_id', $this->users->userId($user))
            ->where('session_hash', '!=', hash('sha256', (string) $request->session()->getId()))
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $this->audit->record('auth.session_revoked', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null, [
            'scope' => 'other_sessions',
        ]);

        return back()->with('status', 'Andere sessies ingetrokken.');
    }
}
