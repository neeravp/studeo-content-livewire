<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Gallery;

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Response;
use Studeo\ContentLivewire\Support\BlockRendererRegistry;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Renders local/testing archetype showcase pages using dual-mode Content Blade components.
 */
final class GalleryShowcaseController
{
    public function __invoke(
        string $archetype,
        ResponseFactory $responses,
        BlockRendererRegistry $renderers,
    ): Response {
        $summary = ShowcaseCatalog::find($archetype);
        $view = ShowcaseFixtures::build($archetype, '/content-livewire-gallery/media');

        if ($summary === null || $view === null) {
            throw new NotFoundHttpException;
        }

        $renderers->register('resource_badge', 'content-livewire::gallery.blocks.resource-badge');

        /** @var view-string $viewName */
        $viewName = 'content-livewire::gallery.showcase';

        return $responses->view($viewName, [
            'archetype' => $archetype,
            'summary' => $summary,
            'documentView' => $view,
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
