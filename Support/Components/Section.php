<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Studeo\Content\Data\SectionData;
use Studeo\ContentLivewire\Support\ContentRenderContext;

/**
 * Dual-mode Section component that pushes the resolved SectionData onto ContentRenderContext before slot evaluation.
 */
final class Section extends Component
{
    public ?SectionData $resolvedSection = null;

    public string $componentPrefix = 'content';

    public function __construct(
        public readonly ContentRenderContext $contentContext,
        ?SectionData $section = null,
        ?string $key = null,
        ?string $path = null,
    ) {
        $this->componentPrefix = $contentContext->componentPrefix();
        $this->resolvedSection = $contentContext->resolveSection($section, $key ?? $path);
        $contentContext->pushSection($this->resolvedSection);
    }

    public function render(): View
    {
        /** @var view-string $viewName */
        $viewName = 'content-livewire::components.section';

        return view($viewName);
    }
}
