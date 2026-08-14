<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deyvo_auth_mfa_factors', function (Blueprint $table): void {
            $table->id();
            $table->string('user_type');
            $table->string('user_id');
            $table->string('type', 32);
            $table->string('name')->nullable();
            $table->text('secret')->nullable();
            $table->timestamp('enabled_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->index(['user_type', 'user_id', 'type'], 'deyvo_auth_mfa_user_type_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deyvo_auth_mfa_factors');
    }
};
