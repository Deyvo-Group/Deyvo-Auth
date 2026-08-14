<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deyvo_auth_recovery_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('user_type');
            $table->string('user_id');
            $table->string('code_hash');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->index(['user_type', 'user_id', 'used_at'], 'deyvo_auth_recovery_user_used_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deyvo_auth_recovery_codes');
    }
};
