<?php

declare(strict_types=1);

namespace Deyvo\Auth\Models;

use Illuminate\Database\Eloquent\Model;

final class MfaFactor extends Model
{
    protected $table = 'deyvo_auth_mfa_factors';

    protected $fillable = [
        'user_type',
        'user_id',
        'type',
        'name',
        'secret',
        'enabled_at',
        'last_used_at',
    ];

    protected $casts = [
        'secret' => 'encrypted',
        'enabled_at' => 'datetime',
        'last_used_at' => 'datetime',
    ];
}
