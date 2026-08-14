<?php

declare(strict_types=1);

namespace Deyvo\Auth\Http\Middleware;

use Closure;
use Deyvo\Auth\Models\AuthSession;
use Deyvo\Auth\Support\AuthAuditLogger;
use Deyvo\Auth\Support\UserModelResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnforceSessionTimeouts
{
    public function __construct(
        private AuthAuditLogger $audit,
        private UserModelResolver $users,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $guardName = (string) config('deyvo-auth.guard', 'web');
        $guard = Auth::guard($guardName);
        $user = $guard->user();

        if ($user === null) {
            return $next($request);
        }

        $now = time();
        $createdKey = 'deyvo_auth.session_created_at';
        $activityKey = 'deyvo_auth.session_last_activity_at';
        $createdAt = (int) $request->session()->get($createdKey, $now);
        $lastActivityAt = (int) $request->session()->get($activityKey, $now);
        $idleTimeout = max(0, (int) config('deyvo-auth.sessions.idle_timeout', 7200));
        $absoluteTimeout = max(0, (int) config('deyvo-auth.sessions.absolute_timeout', 43200));

        $request->session()->put($createdKey, $createdAt);

        if (($idleTimeout > 0 && $now - $lastActivityAt > $idleTimeout) || ($absoluteTimeout > 0 && $now - $createdAt > $absoluteTimeout)) {
            $this->audit->record('auth.session_expired', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null);
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        $sessionHash = hash('sha256', (string) $request->session()->getId());

        if (AuthSession::query()->where('session_hash', $sessionHash)->whereNotNull('revoked_at')->exists()) {
            $this->audit->record('auth.session_revoked_logout', $user instanceof \Illuminate\Database\Eloquent\Model ? $user : null);
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        $request->session()->put($activityKey, $now);
        $this->touchSession($request, $user, $createdAt, $now, $absoluteTimeout);

        return $next($request);
    }

    private function touchSession(Request $request, mixed $user, int $createdAt, int $now, int $absoluteTimeout): void
    {
        if (! $user instanceof \Illuminate\Contracts\Auth\Authenticatable) {
            return;
        }

        AuthSession::query()->updateOrCreate([
            'session_hash' => hash('sha256', (string) $request->session()->getId()),
        ], [
            'user_type' => $this->users->userType($user),
            'user_id' => $this->users->userId($user),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1024),
            'authenticated_at' => now()->setTimestamp($createdAt),
            'last_activity_at' => now()->setTimestamp($now),
            'expires_at' => $absoluteTimeout > 0 ? now()->setTimestamp($createdAt + $absoluteTimeout) : null,
        ]);
    }
}
