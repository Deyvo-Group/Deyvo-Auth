<?php

declare(strict_types=1);

use Deyvo\Auth\Http\Controllers\Auth\AuthenticatedSessionController;
use Deyvo\Auth\Http\Controllers\Auth\ConfirmablePasswordController;
use Deyvo\Auth\Http\Controllers\Auth\EmailVerificationNotificationController;
use Deyvo\Auth\Http\Controllers\Auth\EmailVerificationPromptController;
use Deyvo\Auth\Http\Controllers\Auth\MfaChallengeController;
use Deyvo\Auth\Http\Controllers\Auth\NewPasswordController;
use Deyvo\Auth\Http\Controllers\Auth\PasswordResetLinkController;
use Deyvo\Auth\Http\Controllers\Auth\RecoveryCodeController;
use Deyvo\Auth\Http\Controllers\Auth\RegisteredUserController;
use Deyvo\Auth\Http\Controllers\Auth\TotpSetupController;
use Deyvo\Auth\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

$path = trim((string) config('deyvo-auth.path', 'auth'), '/');
$guard = (string) config('deyvo-auth.guard', 'web');
$authMiddleware = $guard !== '' ? "auth:{$guard}" : 'auth';
$guestMiddleware = $guard !== '' ? "guest:{$guard}" : 'guest';

Route::prefix($path)
    ->middleware(config('deyvo-auth.routes.middleware', ['web']))
    ->group(function () use ($authMiddleware, $guestMiddleware): void {
        Route::middleware($guestMiddleware)->group(function (): void {
            Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
            Route::post('login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

            if (config('deyvo-auth.registration.enabled', false)) {
                Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
                Route::post('register', [RegisteredUserController::class, 'store'])->name('register.store');
            }

            if (config('deyvo-auth.password_reset.enabled', true)) {
                Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
                Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
                Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
                Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');
            }
        });

        Route::middleware($authMiddleware)->group(function (): void {
            Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

            Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
            Route::post('confirm-password', [ConfirmablePasswordController::class, 'store'])->name('password.confirm.store');

            Route::get('verify-email', EmailVerificationPromptController::class)->name('verification.notice');
            Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
                ->middleware(['signed', 'throttle:6,1'])
                ->name('verification.verify');
            Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
                ->middleware('throttle:6,1')
                ->name('verification.send');

            Route::get('mfa/challenge', [MfaChallengeController::class, 'show'])->name('deyvo.auth.mfa.challenge.show');
            Route::post('mfa/challenge', [MfaChallengeController::class, 'store'])->name('deyvo.auth.mfa.challenge.store');
            Route::get('mfa/setup', [TotpSetupController::class, 'show'])->name('deyvo.auth.mfa.setup.show');
            Route::post('mfa/setup', [TotpSetupController::class, 'store'])->name('deyvo.auth.mfa.setup.store');
            Route::delete('mfa/setup', [TotpSetupController::class, 'destroy'])->name('deyvo.auth.mfa.setup.destroy');
            Route::get('mfa/recovery-codes', [RecoveryCodeController::class, 'index'])->name('deyvo.auth.mfa.recovery-codes.index');
            Route::post('mfa/recovery-codes', [RecoveryCodeController::class, 'store'])->name('deyvo.auth.mfa.recovery-codes.store');
        });
    });
