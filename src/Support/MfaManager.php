<?php

declare(strict_types=1);

namespace Deyvo\Auth\Support;

use Deyvo\Auth\Models\MfaFactor;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final class MfaManager
{
    public function __construct(
        private UserModelResolver $users,
    ) {
    }

    public function enabled(): bool
    {
        return (bool) config('deyvo-auth.mfa.enabled', true);
    }

    public function requiredForDashboard(): bool
    {
        return $this->enabled() && (bool) config('deyvo-auth.mfa.required_for_dashboard', false);
    }

    public function userHasMfa(Model|Authenticatable $user): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        return $this->factors($user)->whereNotNull('enabled_at')->exists();
    }

    public function userRequiresChallenge(Model|Authenticatable $user, bool $dashboardContext = false): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        return $this->userHasMfa($user) || ($dashboardContext && $this->requiredForDashboard());
    }

    public function activeTotpFactor(Model|Authenticatable $user): ?MfaFactor
    {
        return $this->factors($user)
            ->where('type', 'totp')
            ->whereNotNull('enabled_at')
            ->latest('id')
            ->first();
    }

    public function markChallengePassed(Request $request, Model|Authenticatable $user): void
    {
        $request->session()->put($this->challengeSessionKey($user), time());
        $request->session()->forget('deyvo_auth.mfa_pending');
    }

    public function challengePassed(Request $request, Model|Authenticatable $user): bool
    {
        return is_int($request->session()->get($this->challengeSessionKey($user)));
    }

    public function forgetChallenge(Request $request, Model|Authenticatable $user): void
    {
        $request->session()->forget($this->challengeSessionKey($user));
    }

    public function setupRequired(Model|Authenticatable $user, bool $dashboardContext = true): bool
    {
        return $dashboardContext && $this->requiredForDashboard() && ! $this->userHasMfa($user);
    }

    public function factors(Model|Authenticatable $user)
    {
        return MfaFactor::query()
            ->where('user_type', $this->users->userType($user))
            ->where('user_id', $this->users->userId($user));
    }

    private function challengeSessionKey(Model|Authenticatable $user): string
    {
        return 'deyvo_auth.mfa_passed.'.config('deyvo-auth.guard', 'web').'.'.$this->users->userType($user).'.'.$this->users->userId($user);
    }
}
