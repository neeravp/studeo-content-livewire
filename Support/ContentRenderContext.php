<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Studeo\Content\Data\ArticleData;
use Studeo\Content\Data\BlockData;
use Studeo\Content\Data\SectionData;
use Studeo\Content\DocumentView;

/**
 * Request-scoped render context stack tracking active document, section, and article nodes.
 */
final class ContentRenderContext
{
    /** @var list<DocumentFrame> */
    private array $documents = [];

    /** @var list<?SectionData> */
    private array $sections = [];

    /** @var list<?ArticleData> */
    private array $articles = [];

    /**
     * @param  array<string, SectionPolicy>  $sectionPolicies
     * @param  array<string, bool>  $abilities
     */
    public function pushDocument(
        DocumentView $view,
        bool $editable = false,
        bool $preview = false,
        ?string $actorId = null,
        array $sectionPolicies = [],
        array $abilities = [],
        bool $hideEmptyArticleControls = false,
        bool $hideEmptySectionControls = false,
    ): void {
        $this->documents[] = new DocumentFrame($view, $editable, $preview, $actorId, $sectionPolicies, $abilities, $hideEmptyArticleControls, $hideEmptySectionControls);
    }

    public function popDocument(): void
    {
        array_pop($this->documents);
    }

    public function currentFrame(): ?DocumentFrame
    {
        return $this->lastItem($this->documents);
    }

    public function currentDocument(): ?DocumentView
    {
        return $this->currentFrame()?->view;
    }

    public function isEditable(): bool
    {
        $frame = $this->currentFrame();

        return $frame !== null && $frame->editable && ! $frame->preview;
    }

    public function isPreview(): bool
    {
        $frame = $this->currentFrame();

        return $frame === null ? false : $frame->preview;
    }

    public function actorId(): ?string
    {
        return $this->currentFrame()?->actorId;
    }

    public function sectionPolicy(?string $sectionKey): ?SectionPolicy
    {
        if (! $this->isFilledString($sectionKey)) {
            return null;
        }

        return $this->currentFrame()?->sectionPolicies[$sectionKey] ?? null;
    }

    /**
     * @return array<string, bool>
     */
    public function abilities(): array
    {
        $frame = $this->currentFrame();

        return $frame === null ? [] : $frame->abilities;
    }

    public function pushSection(?SectionData $section): void
    {
        $this->sections[] = $section;
    }

    public function popSection(): void
    {
        array_pop($this->sections);
    }

    public function currentSection(): ?SectionData
    {
        return $this->lastItem($this->sections);
    }

    public function pushArticle(?ArticleData $article): void
    {
        $this->articles[] = $article;
    }

    public function popArticle(): void
    {
        array_pop($this->articles);
    }

    public function currentArticle(): ?ArticleData
    {
        return $this->lastItem($this->articles);
    }

    public function resolveSection(?SectionData $section = null, ?string $key = null): ?SectionData
    {
        $resolved = $section ?? $this->lookupSectionByKey($key);

        if ($resolved === null || $this->shouldSuppressHidden($resolved->isVisible)) {
            return null;
        }

        return $resolved;
    }

    public function resolveArticle(?ArticleData $article = null, ?string $path = null, ?string $key = null): ?ArticleData
    {
        $resolved = $article ?? $this->lookupArticle($path, $key);

        if ($resolved === null || $this->shouldSuppressHidden($resolved->isVisible)) {
            return null;
        }

        return $resolved;
    }

    /**
     * @return list<BlockData>
     */
    public function resolveSlotBlocks(string $slot = 'default', ?string $articlePath = null, ?ArticleData $article = null): array
    {
        $target = $article ?? $this->resolveSlotArticle($articlePath);
        $blocks = $target === null ? [] : $target->blocksInSlot($slot);

        return $this->filterVisibleBlocks($blocks);
    }

    public function resolveBlock(?BlockData $block = null, ?string $path = null, ?string $key = null): ?BlockData
    {
        $resolved = $block ?? $this->lookupBlock($path, $key);

        if ($resolved === null || $this->shouldSuppressHidden($resolved->isVisible)) {
            return null;
        }

        return $resolved;
    }

    public function componentPrefix(): string
    {
        $configured = config('content-livewire.component_prefix', 'content');

        return is_string($configured) && $configured !== '' ? $configured : 'content';
    }

    private function lookupSectionByKey(?string $key): ?SectionData
    {
        if (! $this->isFilledString($key)) {
            return $this->currentSection();
        }

        return $this->currentDocument()?->section($key);
    }

    private function lookupArticle(?string $path, ?string $key): ?ArticleData
    {
        if ($this->isFilledString($path)) {
            return $this->currentDocument()?->article($path);
        }

        if ($this->isFilledString($key)) {
            return $this->currentSection()?->article($key);
        }

        return $this->currentArticle();
    }

    private function resolveSlotArticle(?string $articlePath): ?ArticleData
    {
        if ($this->isFilledString($articlePath)) {
            return $this->resolveArticle(null, $articlePath);
        }

        return $this->currentArticle();
    }

    private function lookupBlock(?string $path, ?string $key): ?BlockData
    {
        if ($this->isFilledString($path)) {
            return $this->currentDocument()?->block($path);
        }

        if ($this->isFilledString($key)) {
            return $this->currentArticle()?->block($key);
        }

        return null;
    }

    /**
     * @param  list<BlockData>  $blocks
     * @return list<BlockData>
     */
    private function filterVisibleBlocks(array $blocks): array
    {
        if ($this->isEditable()) {
            return $blocks;
        }

        return array_values(array_filter(
            $blocks,
            static fn (BlockData $block): bool => $block->isVisible,
        ));
    }

    private function shouldSuppressHidden(bool $isVisible): bool
    {
        return ! $isVisible && ! $this->isEditable();
    }

    /**
     * @template T
     *
     * @param  list<T>  $stack
     * @return T|null
     */
    private function lastItem(array $stack): mixed
    {
        $count = count($stack);

        return $count === 0 ? null : $stack[$count - 1];
    }

    /**
     * @phpstan-assert-if-true non-empty-string $value
     */
    private function isFilledString(?string $value): bool
    {
        return $value !== null && $value !== '';
    }
}
