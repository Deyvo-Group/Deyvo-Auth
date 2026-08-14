<?php

declare(strict_types=1);

namespace Deyvo\Auth\Support;

use Deyvo\Auth\Models\RecoveryCode;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

final class RecoveryCodeManager
{
    public function __construct(
        private UserModelResolver $users,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function regenerate(Model|Authenticatable $user): array
    {
        $this->codes($user)->delete();

        $plain = [];
        $count = max(1, (int) config('deyvo-auth.mfa.recovery_code_count', 8));

        for ($i = 0; $i < $count; $i++) {
            $code = $this->makeCode();
            $plain[] = $this->format($code);

            RecoveryCode::query()->create([
                'user_type' => $this->users->userType($user),
                'user_id' => $this->users->userId($user),
                'code_hash' => Hash::make($code),
            ]);
        }

        return $plain;
    }

    public function verify(Model|Authenticatable $user, string $code): bool
    {
        $normalized = $this->normalize($code);

        if ($normalized === '') {
            return false;
        }

        foreach ($this->codes($user)->whereNull('used_at')->get() as $recoveryCode) {
            if (Hash::check($normalized, $recoveryCode->code_hash)) {
                $recoveryCode->forceFill(['used_at' => now()])->save();

                return true;
            }
        }

        return false;
    }

    public function remaining(Model|Authenticatable $user): int
    {
        return $this->codes($user)->whereNull('used_at')->count();
    }

    public function codes(Model|Authenticatable $user)
    {
        return RecoveryCode::query()
            ->where('user_type', $this->users->userType($user))
            ->where('user_id', $this->users->userId($user));
    }

    private function makeCode(): string
    {
        return strtoupper(bin2hex(random_bytes(6)));
    }

    private function normalize(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Z0-9]/i', '', $code) ?? '');
    }

    private function format(string $code): string
    {
        return implode('-', str_split($code, 4));
    }
}
