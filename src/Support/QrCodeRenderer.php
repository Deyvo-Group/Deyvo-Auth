<?php

declare(strict_types=1);

namespace Deyvo\Auth\Support;

use BaconQrCode\Renderer\Color\Gray;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\HtmlString;

final class QrCodeRenderer
{
    public function svg(string $content, int $size = 240): HtmlString
    {
        $renderer = new ImageRenderer(
            new RendererStyle(
                $size,
                2,
                fill: Fill::uniformColor(new Gray(100), new Gray(0)),
            ),
            new SvgImageBackEnd(),
        );

        $svg = (new Writer($renderer))->writeString($content);

        return new HtmlString($this->hardenSvg($svg));
    }

    private function hardenSvg(string $svg): string
    {
        return str_replace(
            '<svg ',
            '<svg role="img" aria-label="QR-code voor authenticator-app" ',
            $svg,
        );
    }
}
