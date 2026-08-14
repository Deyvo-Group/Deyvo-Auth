    <h1>E-mail veriferen</h1>
    <p data-deyvo-auth-muted>Gebruik de link in je e-mail om je account te veriferen.</p>

    @if (session('status') === 'verification-link-sent')
        <div data-deyvo-auth-status>Er is een nieuwe verificatielink verstuurd.</div>
    @endif

    <div data-deyvo-auth-actions>
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit">Nieuwe link sturen</button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Uitloggen</button>
        </form>
    </div>
