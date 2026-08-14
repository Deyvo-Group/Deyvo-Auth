    <h1>MFA instellen</h1>
    <p data-deyvo-auth-muted>Scan de QR-code met je authenticator-app en vul daarna de zescijferige code in.</p>

    <div data-deyvo-auth-qr>
        {{ $qrCode }}
    </div>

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
