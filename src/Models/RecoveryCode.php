<?php

declare(strict_types=1);

namespace Deyvo\Auth\Models;

use Illuminate\Database\Eloquent\Model;

final class RecoveryCode extends Model
{
    protected $table = 'deyvo_auth_recovery_codes';

    protected $fillable = [
        'user_type',
        'user_id',
        'code_hash',
        'used_at',
    ];

    protected $casts = [
        'used_at' => 'datetime',
    ];
}
