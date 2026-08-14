    <h1>Beveiligingscode</h1>
    <p data-deyvo-auth-muted>Vul een code uit je authenticator-app in. Een recovery code kan ook.</p>

    <form method="POST" action="{{ route('deyvo.auth.mfa.challenge.store') }}">
        @csrf
        <label for="code">Code</label>
        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" required autofocus>
        @error('code')
            <p data-deyvo-auth-error>{{ $message }}</p>
        @enderror

        <div data-deyvo-auth-actions>
            <button type="submit">Controleren</button>
        </div>
    </form>
