    <h1>Nieuw wachtwoord</h1>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" autocomplete="username" value="{{ old('email', $request->email) }}" required>
        @error('email')
            <p data-deyvo-auth-error>{{ $message }}</p>
        @enderror

        <label for="password">Wachtwoord</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required>
        @error('password')
            <p data-deyvo-auth-error>{{ $message }}</p>
        @enderror

        <label for="password_confirmation">Herhaal wachtwoord</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

        <div data-deyvo-auth-actions>
            <button type="submit">Wachtwoord opslaan</button>
        </div>
    </form>
