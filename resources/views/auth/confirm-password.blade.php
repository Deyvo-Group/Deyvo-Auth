    <h1>Wachtwoord bevestigen</h1>
    <p data-deyvo-auth-muted>Bevestig je wachtwoord voor deze beveiligde actie.</p>

    <form method="POST" action="{{ route('password.confirm.store') }}">
        @csrf
        <label for="password">Wachtwoord</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required autofocus>
        @error('password')
            <p data-deyvo-auth-error>{{ $message }}</p>
        @enderror

        <div data-deyvo-auth-actions>
            <button type="submit">Bevestigen</button>
        </div>
    </form>
