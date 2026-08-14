<style>
    [data-deyvo-auth-security] { display: grid; gap: 1.25rem; color: #111827; }
    [data-deyvo-auth-security-grid] { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(18rem, 1fr)); }
    [data-deyvo-auth-security-card] { border: 1px solid #e5e7eb; border-radius: .5rem; background: #fff; padding: 1rem; }
    [data-deyvo-auth-security] h1 { margin: 0; font-size: 1.875rem; line-height: 2.25rem; }
    [data-deyvo-auth-security] h2 { margin: 0 0 .75rem; font-size: 1rem; line-height: 1.5rem; }
    [data-deyvo-auth-security] label { display: block; margin-top: .75rem; font-size: .875rem; font-weight: 650; }
    [data-deyvo-auth-security] input { box-sizing: border-box; margin-top: .375rem; width: 100%; border: 1px solid #d1d5db; border-radius: .375rem; padding: .55rem .65rem; font: inherit; }
    [data-deyvo-auth-security] button, [data-deyvo-auth-security-button] { display: inline-flex; align-items: center; justify-content: center; border: 0; border-radius: .375rem; background: #111827; color: #fff; padding: .55rem .8rem; font-weight: 700; text-decoration: none; cursor: pointer; }
    [data-deyvo-auth-security-muted] { color: #6b7280; font-size: .875rem; }
    [data-deyvo-auth-security-status] { border: 1px solid #bbf7d0; border-radius: .375rem; background: #f0fdf4; padding: .75rem; color: #166534; }
    [data-deyvo-auth-security-error] { margin-top: .35rem; color: #b91c1c; font-size: .875rem; }
    [data-deyvo-auth-security-actions] { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1rem; }
    [data-deyvo-auth-security-session] { display: grid; gap: .35rem; border-top: 1px solid #e5e7eb; padding: .75rem 0; }
</style>

<div data-deyvo-auth-security>
    <div>
        <h1>Accountbeveiliging</h1>
        <p data-deyvo-auth-security-muted>Beheer wachtwoord, MFA, recovery codes en actieve sessies.</p>
    </div>

    @if (session('status'))
        <div data-deyvo-auth-security-status>{{ session('status') }}</div>
    @endif

    <div data-deyvo-auth-security-grid>
        <section data-deyvo-auth-security-card>
            <h2>Wachtwoord</h2>
            <form method="POST" action="{{ route('deyvo.auth.dashboard.password.update') }}">
                @csrf
                @method('PUT')

                <label for="current_password">Huidig wachtwoord</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                @error('current_password')
                    <p data-deyvo-auth-security-error>{{ $message }}</p>
                @enderror

                <label for="password">Nieuw wachtwoord</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required>
                @error('password')
                    <p data-deyvo-auth-security-error>{{ $message }}</p>
                @enderror

                <label for="password_confirmation">Herhaal nieuw wachtwoord</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

                <div data-deyvo-auth-security-actions>
                    <button type="submit">Opslaan</button>
                </div>
            </form>
        </section>

        <section data-deyvo-auth-security-card>
            <h2>MFA</h2>
            <p data-deyvo-auth-security-muted>
                Status: {{ $mfaEnabled ? 'actief' : 'niet ingesteld' }}.
                @if ($mfaRequired)
                    MFA is verplicht voor dashboardtoegang.
                @endif
            </p>
            <p data-deyvo-auth-security-muted>Recovery codes over: {{ $recoveryCodesRemaining }}.</p>

            <div data-deyvo-auth-security-actions>
                <a href="{{ route('deyvo.auth.mfa.setup.show') }}" data-deyvo-auth-security-button>{{ $mfaEnabled ? 'Opnieuw instellen' : 'Instellen' }}</a>
                @if ($mfaEnabled)
                    <a href="{{ route('deyvo.auth.mfa.recovery-codes.index') }}" data-deyvo-auth-security-button>Recovery codes</a>
                @endif
            </div>

            @if ($mfaEnabled)
                <form method="POST" action="{{ route('deyvo.auth.mfa.setup.destroy') }}">
                    @csrf
                    @method('DELETE')
                    <label for="disable_password">Wachtwoord</label>
                    <input id="disable_password" name="password" type="password" autocomplete="current-password" required>
                    <label for="disable_code">MFA-code</label>
                    <input id="disable_code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" required>
                    <div data-deyvo-auth-security-actions>
                        <button type="submit">MFA uitschakelen</button>
                    </div>
                </form>
            @endif
        </section>
    </div>

    <section data-deyvo-auth-security-card>
        <h2>Actieve sessies</h2>

        @forelse ($sessions as $session)
            <div data-deyvo-auth-security-session>
                <strong>{{ $session->ip_address ?? 'Onbekend IP' }}</strong>
                <span data-deyvo-auth-security-muted>{{ $session->user_agent ? \Illuminate\Support\Str::limit($session->user_agent, 120) : 'Onbekende browser' }}</span>
                <span data-deyvo-auth-security-muted>
                    Laatste activiteit: {{ $session->last_activity_at?->diffForHumans() ?? 'onbekend' }}
                    @if ($session->revoked_at)
                        · ingetrokken
                    @endif
                </span>
                @if (! $session->revoked_at)
                    <form method="POST" action="{{ route('deyvo.auth.dashboard.sessions.destroy', $session) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Intrekken</button>
                    </form>
                @endif
            </div>
        @empty
            <p data-deyvo-auth-security-muted>Er zijn nog geen sessies geregistreerd.</p>
        @endforelse

        <form method="POST" action="{{ route('deyvo.auth.dashboard.sessions.revoke-other') }}">
            @csrf
            <div data-deyvo-auth-security-actions>
                <button type="submit">Andere sessies intrekken</button>
            </div>
        </form>
    </section>
</div>
