# Deyvo Auth Dashboard Contract

`deyvo/auth` voegt een security-scherm toe aan het Deyvo-dashboard op:

~~~text
/{DEYVO_DASHBOARD_PATH}/security
~~~

Standaard is dat `/dashboard/security`.

## Middleware

De package-dashboardroutes gebruiken standaard:

~~~php
['web', 'auth', 'verified', 'deyvo.auth.session', 'deyvo.auth.mfa.required']
~~~

`deyvo.auth.session` handhaaft idle en absolute timeouts. `deyvo.auth.mfa.required` redirect naar MFA setup wanneer dashboard-MFA verplicht is maar nog niet is ingesteld, en naar de MFA challenge wanneer een actieve factor bestaat maar de sessie nog niet is gechallenged.

## Core-integratie

Wanneer `deyvo/core` aanwezig is en `Deyvo\Core\Dashboard\DashboardManager` in de container staat, registreert Auth automatisch een navigatie-item:

~~~php
[
    'label' => 'Beveiliging',
    'route' => 'deyvo.auth.dashboard.security.show',
    'active' => 'deyvo.auth.dashboard.*',
    'sort' => 38,
]
~~~

Hosts kunnen dit uitzetten door `deyvo-auth.dashboard.enabled` op `false` te zetten of eigen middleware/routes te gebruiken.

## Security-scherm

Het security-scherm bevat:

- wachtwoord wijzigen;
- MFA-status en setup-link;
- recovery-codebeheer;
- actieve sessies;
- sessies intrekken.

Recovery codes worden alleen direct na generatie getoond. Daarna bewaart de package uitsluitend hashes.

## Relevante config

~~~php
'dashboard' => [
    'enabled' => true,
    'path' => env('DEYVO_DASHBOARD_PATH', 'dashboard'),
    'middleware' => ['web', 'auth', 'verified', 'deyvo.auth.session', 'deyvo.auth.mfa.required'],
],

'mfa' => [
    'enabled' => true,
    'required_for_dashboard' => env('DEYVO_AUTH_MFA_REQUIRED_FOR_DASHBOARD', false),
],
~~~
