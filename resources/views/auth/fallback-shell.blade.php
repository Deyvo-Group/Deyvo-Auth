<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ config('app.name', 'Deyvo') }}</title>
    @include('deyvo-auth::auth.styles')
</head>
<body data-deyvo-auth style="margin: 0; min-height: 100vh; background: #f3f4f6;">
    <div data-deyvo-auth-wrap>
        <div data-deyvo-auth-panel>
            @include($view, $viewData)
        </div>
    </div>
</body>
</html>
