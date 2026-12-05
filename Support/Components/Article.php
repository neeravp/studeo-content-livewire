<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Studeo\Content\Data\ArticleData;
use Studeo\ContentLivewire\Support\ContentRenderContext;

/**
 * Dual-mode Article component that pushes the resolved ArticleData onto ContentRenderContext before slot evaluation.
 */
final class Article extends Component
{
    public ?ArticleData $resolvedArticle = null;

    public string $componentPrefix = 'content';

    public function __construct(
        public readonly ContentRenderContext $contentContext,
        ?ArticleData $article = null,
        ?string $path = null,
        ?string $key = null,
    ) {
        $this->componentPrefix = $contentContext->componentPrefix();
        $this->resolvedArticle = $contentContext->resolveArticle($article, $path, $key);
        $contentContext->pushArticle($this->resolvedArticle);
    }

    public function render(): View
    {
        /** @var view-string $viewName */
        $viewName = 'content-livewire::components.article';

        return view($viewName);
    }
}
