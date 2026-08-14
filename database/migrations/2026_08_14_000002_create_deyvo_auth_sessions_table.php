<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deyvo_auth_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('user_type');
            $table->string('user_id');
            $table->string('session_hash', 64)->unique();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('authenticated_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['user_type', 'user_id', 'revoked_at'], 'deyvo_auth_sessions_user_revoked_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deyvo_auth_sessions');
    }
};
