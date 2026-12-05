<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Gallery;

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Serves deterministic inline SVG showcase media assets in local/testing environments.
 */
final class GalleryMediaController
{
    public function __invoke(string $slug, ResponseFactory $responses): Response
    {
        $svg = $this->svgFor($slug);

        if ($svg === null) {
            throw new NotFoundHttpException;
        }

        return $responses->make($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=utf-8',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    private function svgFor(string $slug): ?string
    {
        return match ($slug) {
            'solar' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 450"><rect width="800" height="450" fill="#1e1b4b"/><circle cx="640" cy="110" r="64" fill="#facc15"/><path d="M0 340 L260 220 L520 310 L800 180 L800 450 L0 450 Z" fill="#4f46e5"/></svg>',
            'lab' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 500"><rect width="800" height="500" fill="#0f172a"/><rect x="120" y="100" width="560" height="300" rx="24" fill="#1e293b" stroke="#38bdf8" stroke-width="6"/><circle cx="400" cy="250" r="75" fill="#7c3aed"/></svg>',
            'pillar' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 360"><rect width="640" height="360" fill="#14532d"/><rect x="80" y="70" width="480" height="220" rx="16" fill="#16a34a"/></svg>',
            default => null,
        };
    }
}
