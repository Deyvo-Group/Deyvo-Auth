    <h1>Recovery codes</h1>
    <p data-deyvo-auth-muted>Je hebt nog {{ $remaining }} ongebruikte recovery codes.</p>

    <form method="POST" action="{{ route('deyvo.auth.mfa.recovery-codes.store') }}">
        @csrf
        <div data-deyvo-auth-actions>
            <button type="submit">Nieuwe codes maken</button>
            <a href="{{ route('deyvo.auth.dashboard.security.show') }}" data-deyvo-auth-muted>Terug naar security</a>
        </div>
    </form>
