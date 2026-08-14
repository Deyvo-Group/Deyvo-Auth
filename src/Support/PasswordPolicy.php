<?php

declare(strict_types=1);

namespace Deyvo\Auth\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

final class PasswordPolicy
{
    /**
     * @param array<int, string> $contextWords
     * @return array<int, string>
     */
    public function errors(string $password, bool $mfaRequired = false, array $contextWords = []): array
    {
        $errors = [];
        $length = mb_strlen($password);
        $minimum = $this->minimumLength($mfaRequired);
        $maximum = $this->maximumLength();

        if ($length < $minimum) {
            $errors[] = "Gebruik minimaal {$minimum} tekens.";
        }

        if ($length > $maximum) {
            $errors[] = "Gebruik maximaal {$maximum} tekens; wachtwoorden worden nooit stil afgekapt.";
        }

        if ($this->isBlocked($password, $contextWords)) {
            $errors[] = 'Kies een minder voorspelbaar wachtwoord.';
        }

        if ($this->isBreached($password)) {
            $errors[] = 'Dit wachtwoord komt voor in bekende datalekken.';
        }

        return $errors;
    }

    public function passes(string $password, bool $mfaRequired = false, array $contextWords = []): bool
    {
        return $this->errors($password, $mfaRequired, $contextWords) === [];
    }

    public function minimumLength(bool $mfaRequired = false): int
    {
        $key = $mfaRequired ? 'min_length_with_mfa' : 'min_length_single_factor';

        return max(1, (int) config("deyvo-auth.password.{$key}", $mfaRequired ? 8 : 15));
    }

    public function maximumLength(): int
    {
        return max(64, (int) config('deyvo-auth.password.max_length', 128));
    }

    /**
     * @param array<int, string> $contextWords
     */
    private function isBlocked(string $password, array $contextWords): bool
    {
        if (! config('deyvo-auth.password.blocklist.enabled', true)) {
            return false;
        }

        $candidate = $this->normalize($password);
        $words = config('deyvo-auth.password.blocklist.words', []);

        if (! is_array($words)) {
            $words = [];
        }

        foreach ([...$words, ...$contextWords] as $word) {
            if (! is_scalar($word)) {
                continue;
            }

            $normalized = $this->normalize((string) $word);

            if ($normalized !== '' && ($candidate === $normalized || str_contains($candidate, $normalized))) {
                return true;
            }
        }

        return false;
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(preg_replace('/\s+/u', '', trim($value)) ?? '');
    }

    private function isBreached(string $password): bool
    {
        if (! config('deyvo-auth.password.breached_check.enabled', false)) {
            return false;
        }

        $hash = strtoupper(sha1($password));
        $prefix = substr($hash, 0, 5);
        $suffix = substr($hash, 5);
        $threshold = max(1, (int) config('deyvo-auth.password.breached_check.threshold', 1));

        try {
            $response = Http::timeout((int) config('deyvo-auth.password.breached_check.timeout', 3))
                ->withHeaders(['Add-Padding' => 'true'])
                ->get("https://api.pwnedpasswords.com/range/{$prefix}");

            if (! $response->ok()) {
                return false;
            }

            foreach (explode("\n", $response->body()) as $line) {
                [$candidateSuffix, $count] = array_pad(explode(':', trim($line), 2), 2, null);

                if ($candidateSuffix === $suffix && (int) $count >= $threshold) {
                    return true;
                }
            }
        } catch (Throwable) {
            return false;
        }

        return false;
    }
}
