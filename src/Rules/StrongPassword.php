<?php

declare(strict_types=1);

namespace Deyvo\Auth\Rules;

use Closure;
use Deyvo\Auth\Support\PasswordPolicy;
use Illuminate\Contracts\Validation\ValidationRule;

final class StrongPassword implements ValidationRule
{
    /**
     * @param array<int, string> $contextWords
     */
    public function __construct(
        private bool $mfaRequired = false,
        private array $contextWords = [],
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $password = is_string($value) ? $value : '';

        foreach (app(PasswordPolicy::class)->errors($password, $this->mfaRequired, $this->contextWords) as $message) {
            $fail($message);
        }
    }
}
