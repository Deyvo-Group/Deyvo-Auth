    <h1>Wachtwoord resetten</h1>
    <p data-deyvo-auth-muted>Vul je e-mailadres in. Als het account bestaat, sturen we een resetlink.</p>

    @if (session('status'))
        <div data-deyvo-auth-status>{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required autofocus>
        @error('email')
            <p data-deyvo-auth-error>{{ $message }}</p>
        @enderror

        <div data-deyvo-auth-actions>
            <button type="submit">Resetlink sturen</button>
            <a href="{{ route('login') }}" data-deyvo-auth-muted>Terug naar inloggen</a>
        </div>
    </form>
