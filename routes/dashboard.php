<?php

declare(strict_types=1);

use Deyvo\Auth\Http\Controllers\Dashboard\PasswordController;
use Deyvo\Auth\Http\Controllers\Dashboard\SecurityController;
use Deyvo\Auth\Http\Controllers\Dashboard\SessionController;
use Illuminate\Support\Facades\Route;

if (config('deyvo-auth.dashboard.enabled', true)) {
    Route::prefix(trim((string) config('deyvo-auth.dashboard.path', 'dashboard'), '/'))
        ->middleware(config('deyvo-auth.dashboard.middleware', ['web', 'auth', 'verified', 'deyvo.auth.session', 'deyvo.auth.mfa.required']))
        ->as('deyvo.auth.dashboard.')
        ->group(function (): void {
            Route::get('security', SecurityController::class)->name('security.show');
            Route::put('security/password', [PasswordController::class, 'update'])->name('password.update');
            Route::delete('security/sessions/{session}', [SessionController::class, 'destroy'])->name('sessions.destroy');
            Route::post('security/sessions/revoke-other', [SessionController::class, 'revokeOther'])->name('sessions.revoke-other');
        });
}
