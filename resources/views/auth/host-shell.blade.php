@extends($layout)

@section($section)
    @include('deyvo-auth::auth.styles')
    <div data-deyvo-auth>
        <div data-deyvo-auth-wrap>
            <div data-deyvo-auth-panel>
                @include($view, $viewData)
            </div>
        </div>
    </div>
@endsection
