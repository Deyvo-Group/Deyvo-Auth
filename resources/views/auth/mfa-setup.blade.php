    <h1>MFA instellen</h1>
    <p data-deyvo-auth-muted>Voeg deze sleutel toe aan je authenticator-app en bevestig daarna een code.</p>

    <ul data-deyvo-auth-list>
        <li data-deyvo-auth-code>{{ $secret }}</li>
        <li data-deyvo-auth-code>{{ $totpUri }}</li>
    </ul>

    <form method="POST" action="{{ route('deyvo.auth.mfa.setup.store') }}">
        @csrf
        <label for="code">Code</label>
        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" required autofocus>
        @error('code')
            <p data-deyvo-auth-error>{{ $message }}</p>
        @enderror

        <div data-deyvo-auth-actions>
            <button type="submit">MFA activeren</button>
        </div>
    </form>
