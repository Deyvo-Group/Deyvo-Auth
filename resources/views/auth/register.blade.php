    <h1>Registreren</h1>

    <form method="POST" action="{{ route('register.store') }}">
        @csrf

        <label for="name">Naam</label>
        <input id="name" name="name" type="text" autocomplete="name" value="{{ old('name') }}">
        @error('name')
            <p data-deyvo-auth-error>{{ $message }}</p>
        @enderror

        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required>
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
            <button type="submit">Account maken</button>
            <a href="{{ route('login') }}" data-deyvo-auth-muted>Ik heb al een account</a>
        </div>
    </form>
