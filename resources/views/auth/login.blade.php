    <h1>Inloggen</h1>

    @if (session('status'))
        <div data-deyvo-auth-status>{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <label for="identifier">{{ ucfirst($identifier ?? 'email') }}</label>
        <input id="identifier" name="{{ $identifier ?? 'email' }}" type="email" autocomplete="username" value="{{ old($identifier ?? 'email') }}" required autofocus>
        @error($identifier ?? 'email')
            <p data-deyvo-auth-error>{{ $message }}</p>
        @enderror

        <label for="password">Wachtwoord</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        @error('password')
            <p data-deyvo-auth-error>{{ $message }}</p>
        @enderror

        <label>
            <input name="remember" type="checkbox" value="1" style="width: auto; margin-right: .4rem;">
            Ingelogd blijven
        </label>

        <div data-deyvo-auth-actions>
            <button type="submit">Inloggen</button>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" data-deyvo-auth-muted>Wachtwoord vergeten?</a>
            @endif
        </div>
    </form>
