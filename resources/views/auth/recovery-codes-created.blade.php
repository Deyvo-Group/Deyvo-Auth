    <h1>Recovery codes</h1>
    <p data-deyvo-auth-muted>Bewaar deze codes nu. Ze worden hierna niet opnieuw getoond.</p>

    <ul data-deyvo-auth-list>
        @foreach ($codes as $code)
            <li data-deyvo-auth-code>{{ $code }}</li>
        @endforeach
    </ul>

    <div data-deyvo-auth-actions>
        <a href="{{ route('deyvo.auth.dashboard.security.show') }}" data-deyvo-auth-button>Verder</a>
    </div>
