<?php

declare(strict_types=1);

namespace Deyvo\Auth\Support;

use Illuminate\View\View;

trait RendersAuthViews
{
    /**
     * @param array<string, mixed> $data
     */
    protected function authView(string $view, array $data = [], string $title = 'Auth'): View
    {
        $layout = (string) config('deyvo-auth.views.public_layout', 'layout.app');
        $section = (string) config('deyvo-auth.views.public_layout_section', 'content');

        if ($layout !== '' && $section !== '' && view()->exists($layout)) {
            return view('deyvo-auth::auth.host-shell', [
                'layout' => $layout,
                'section' => $section,
                'view' => $view,
                'viewData' => $data,
                'title' => $title,
            ] + $data);
        }

        return view('deyvo-auth::auth.fallback-shell', [
            'view' => $view,
            'viewData' => $data,
            'title' => $title,
        ] + $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function dashboardView(string $view, array $data = [], string $title = 'Dashboard'): View
    {
        if (view()->exists('deyvo::dashboard.layout')) {
            return view('deyvo-auth::dashboard.core-shell', [
                'view' => $view,
                'viewData' => $data,
                'title' => $title,
            ] + $data);
        }

        return $this->authView($view, $data, $title);
    }
}
