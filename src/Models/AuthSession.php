<?php

declare(strict_types=1);

namespace Deyvo\Auth\Models;

use Illuminate\Database\Eloquent\Model;

final class AuthSession extends Model
{
    protected $table = 'deyvo_auth_sessions';

    protected $fillable = [
        'user_type',
        'user_id',
        'session_hash',
        'ip_address',
        'user_agent',
        'authenticated_at',
        'last_activity_at',
        'expires_at',
        'revoked_at',
    ];

    protected $casts = [
        'authenticated_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];
}
