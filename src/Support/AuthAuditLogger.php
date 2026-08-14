<?php

declare(strict_types=1);

namespace Deyvo\Auth\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

final class AuthAuditLogger
{
    public function record(string $event, ?Model $subject = null, array $context = []): void
    {
        if (! config('deyvo-auth.audit.enabled', true)) {
            return;
        }

        $context = $this->sanitize($context);

        try {
            $logger = config('deyvo-auth.audit.logger');

            if (is_string($logger) && $logger !== '' && app()->bound($logger)) {
                app($logger)->record($event, $subject, $context);

                return;
            }

            if (class_exists(\Deyvo\Core\Support\AuditLogger::class) && app()->bound(\Deyvo\Core\Support\AuditLogger::class)) {
                app(\Deyvo\Core\Support\AuditLogger::class)->record($event, $subject, $context);

                return;
            }

            Log::info('Deyvo auth event recorded.', [
                'event' => $event,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'context' => $context,
            ]);
        } catch (Throwable) {
        }
    }

    public function identifierHash(string $identifier): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($identifier)), (string) config('app.key', 'deyvo-auth'));
    }

    private function sanitize(array $context): array
    {
        $sensitive = [
            'code',
            'mfa_code',
            'otp',
            'password',
            'password_confirmation',
            'recovery_code',
            'secret',
            'token',
        ];

        foreach ($context as $key => $value) {
            if (in_array((string) $key, $sensitive, true)) {
                unset($context[$key]);

                continue;
            }

            if (is_array($value)) {
                $context[$key] = $this->sanitize($value);
            }
        }

        return $context;
    }
}
