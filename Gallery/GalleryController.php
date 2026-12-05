<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Gallery;

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Response;

/**
 * Renders the local/testing contract gallery listing every dual-mode Content Blade component and showcase.
 */
final class GalleryController
{
    public function __invoke(ResponseFactory $responses): Response
    {
        /** @var view-string $viewName */
        $viewName = 'content-livewire::gallery.index';

        return $responses->view($viewName, [
            'rows' => ComponentCatalog::all(),
            'showcases' => ShowcaseCatalog::summaries(),
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
