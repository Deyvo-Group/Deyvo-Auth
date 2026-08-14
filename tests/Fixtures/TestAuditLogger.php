<?php

declare(strict_types=1);

namespace Deyvo\Auth\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

final class TestAuditLogger
{
    /**
     * @var array<int, array{event: string, subject: ?Model, context: array}>
     */
    public static array $records = [];

    public function record(string $event, ?Model $subject = null, array $context = []): void
    {
        self::$records[] = [
            'event' => $event,
            'subject' => $subject,
            'context' => $context,
        ];
    }

    public static function reset(): void
    {
        self::$records = [];
    }
}
