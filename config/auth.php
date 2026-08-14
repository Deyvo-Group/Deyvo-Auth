<?php

declare(strict_types=1);

return [
    'enabled' => env('DEYVO_AUTH_ENABLED', true),

    'routes' => [
        'enabled' => env('DEYVO_AUTH_ROUTES_ENABLED', true),
        'middleware' => ['web'],
    ],

    'path' => env('DEYVO_AUTH_PATH', 'auth'),
    'guard' => env('DEYVO_AUTH_GUARD', 'web'),
    'password_broker' => env('DEYVO_AUTH_PASSWORD_BROKER', 'users'),
    'user_model' => env('DEYVO_AUTH_USER_MODEL', env('AUTH_MODEL', App\Models\User::class)),
    'login_identifier' => env('DEYVO_AUTH_LOGIN_IDENTIFIER', 'email'),
    'redirects' => [
        'after_login' => env('DEYVO_AUTH_AFTER_LOGIN', '/dashboard'),
        'after_logout' => env('DEYVO_AUTH_AFTER_LOGOUT', '/'),
        'after_register' => env('DEYVO_AUTH_AFTER_REGISTER', '/dashboard'),
        'after_password_confirm' => env('DEYVO_AUTH_AFTER_PASSWORD_CONFIRM', '/dashboard/security'),
    ],

    'views' => [
        'public_layout' => env('DEYVO_AUTH_PUBLIC_LAYOUT', 'layout.app'),
        'public_layout_section' => env('DEYVO_AUTH_PUBLIC_LAYOUT_SECTION', 'content'),
    ],

    'registration' => [
        'enabled' => env('DEYVO_AUTH_REGISTRATION_ENABLED', false),
    ],

    'email_verification' => [
        'required' => env('DEYVO_AUTH_EMAIL_VERIFICATION_REQUIRED', false),
    ],

    'password_reset' => [
        'enabled' => env('DEYVO_AUTH_PASSWORD_RESET_ENABLED', true),
    ],

    'password' => [
        'min_length_single_factor' => env('DEYVO_AUTH_PASSWORD_MIN_LENGTH_SINGLE_FACTOR', 15),
        'min_length_with_mfa' => env('DEYVO_AUTH_PASSWORD_MIN_LENGTH_WITH_MFA', 8),
        'max_length' => env('DEYVO_AUTH_PASSWORD_MAX_LENGTH', 128),
        'blocklist' => [
            'enabled' => env('DEYVO_AUTH_PASSWORD_BLOCKLIST_ENABLED', true),
            'words' => [
                'password',
                'password1',
                'password123',
                'qwerty',
                'qwerty123',
                'admin',
                'administrator',
                'letmein',
                'welcome',
                'welcome1',
                'changeme',
                'deyvo',
                'deyvo123',
            ],
        ],
        'breached_check' => [
            'enabled' => env('DEYVO_AUTH_PASSWORD_BREACHED_CHECK_ENABLED', false),
            'timeout' => env('DEYVO_AUTH_PASSWORD_BREACHED_CHECK_TIMEOUT', 3),
            'threshold' => env('DEYVO_AUTH_PASSWORD_BREACHED_CHECK_THRESHOLD', 1),
        ],
    ],

    'mfa' => [
        'enabled' => env('DEYVO_AUTH_MFA_ENABLED', true),
        'required_for_dashboard' => env('DEYVO_AUTH_MFA_REQUIRED_FOR_DASHBOARD', false),
        'methods' => ['totp'],
        'issuer' => env('DEYVO_AUTH_MFA_ISSUER', env('APP_NAME', 'Deyvo')),
        'window' => env('DEYVO_AUTH_MFA_WINDOW', 1),
        'recovery_code_count' => env('DEYVO_AUTH_MFA_RECOVERY_CODE_COUNT', 8),
    ],

    'sessions' => [
        'idle_timeout' => env('DEYVO_AUTH_SESSION_IDLE_TIMEOUT', 7200),
        'absolute_timeout' => env('DEYVO_AUTH_SESSION_ABSOLUTE_TIMEOUT', 43200),
    ],

    'rate_limits' => [
        'login' => [
            'max_attempts' => env('DEYVO_AUTH_LOGIN_MAX_ATTEMPTS', 5),
            'decay_seconds' => env('DEYVO_AUTH_LOGIN_DECAY_SECONDS', 60),
        ],
        'password_reset' => [
            'max_attempts' => env('DEYVO_AUTH_PASSWORD_RESET_MAX_ATTEMPTS', 5),
            'decay_seconds' => env('DEYVO_AUTH_PASSWORD_RESET_DECAY_SECONDS', 300),
        ],
        'mfa_challenge' => [
            'max_attempts' => env('DEYVO_AUTH_MFA_CHALLENGE_MAX_ATTEMPTS', 5),
            'decay_seconds' => env('DEYVO_AUTH_MFA_CHALLENGE_DECAY_SECONDS', 60),
        ],
    ],

    'dashboard' => [
        'enabled' => env('DEYVO_AUTH_DASHBOARD_ENABLED', true),
        'path' => env('DEYVO_DASHBOARD_PATH', 'dashboard'),
        'middleware' => ['web', 'auth', 'verified', 'deyvo.auth.session', 'deyvo.auth.mfa.required'],
    ],

    'audit' => [
        'enabled' => env('DEYVO_AUTH_AUDIT_ENABLED', true),
        'logger' => null,
    ],
];
