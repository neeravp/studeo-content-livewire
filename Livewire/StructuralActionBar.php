<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Studeo\Content\Exceptions\ContentException;
use Studeo\ContentLivewire\Support\BlockStructureMutationService;
use Studeo\ContentLivewire\Support\SectionArticleMutationService;
use Studeo\ContentLivewire\Support\StructuralStateReader;

/**
 * Livewire structural bar mounted inside bespoke host Blade templates in edit mode.
 */
final class StructuralActionBar extends Component
{
    #[Locked]
    public int $documentId;

    #[Locked]
    public string $targetType = 'section';

    #[Locked]
    public int $targetId;

    #[Locked]
    public string $slotName = 'default';

    #[Locked]
    public ?bool $hideEmptyArticleControls = null;

    #[Locked]
    public ?bool $hideEmptySectionControls = null;

    public bool $preview = false;

    public bool $confirmDelete = false;

    public string $newBlockType = '';

    public string $newEmbedProvider = '';

    public ?string $errorMessage = null;

    #[On('content-preview-toggled')]
    public function syncPreview(bool $preview): void
    {
        $this->preview = $preview;
        $this->confirmDelete = false;
    }

    public function openInspector(): void
    {
        $this->dispatch('content-open-structural-inspector', targetType: $this->targetType, targetId: $this->targetId);
    }

    public function toggleVisibility(SectionArticleMutationService $service, StructuralStateReader $reader): void
    {
        $row = $this->findCurrentRow($reader->read($this->documentId));

        if ($row === null) {
            return;
        }

        $nextVisible = ! ($row['is_visible'] ?? true);

        $this->runMutation(function () use ($service, $nextVisible): void {
            if ($this->targetType === 'section') {
                $service->updateSection($this->targetId, ['is_visible' => $nextVisible], $this->documentId);

                return;
            }

            $service->updateArticle($this->targetId, ['is_visible' => $nextVisible], $this->documentId);
        });
    }

    public function stampArticle(SectionArticleMutationService $service): void
    {
        $this->runMutation(fn () => $service->stampRepeatableArticle($this->targetId, [], $this->documentId));
    }

    public function addArticle(SectionArticleMutationService $service): void
    {
        $this->runMutation(fn () => $service->createArticle($this->targetId, ['layout' => 'default'], $this->documentId));
    }

    public function addBlock(BlockStructureMutationService $service, string $fallbackType = 'text'): void
    {
        $type = $this->newBlockType !== '' ? $this->newBlockType : $fallbackType;

        $this->runMutation(fn () => $service->createBlock($this->targetId, $type, $this->slotName, $this->newEmbedProvider, $this->documentId));
    }

    public function requestDelete(): void
    {
        $this->confirmDelete = true;
    }

    public function cancelDelete(): void
    {
        $this->confirmDelete = false;
    }

    public function confirmDeleteTarget(SectionArticleMutationService $service): void
    {
        $this->runMutation(function () use ($service): void {
            if ($this->targetType === 'section') {
                $service->deleteSection($this->targetId, $this->documentId);
            } else {
                $service->deleteArticle($this->targetId, $this->documentId);
            }
            $this->confirmDelete = false;
        });
    }

    public function render(StructuralStateReader $reader): View
    {
        $context = $this->resolveViewContext($reader->read($this->documentId));
        $context['shouldHideEmptyArticleControls'] = $this->hideEmptyArticleControls ?? (bool) config('content-livewire.editor.hide_empty_article_controls', false);
        $context['shouldHideEmptySectionControls'] = $this->hideEmptySectionControls ?? (bool) config('content-livewire.editor.hide_empty_section_controls', false);

        /** @var view-string $viewName */
        $viewName = 'content-livewire::livewire.structural-action-bar';

        return view($viewName, $context);
    }

    /**
     * @param  array{document: array<string, mixed>|null, sections: list<array<string, mixed>>}  $tree
     * @return array<string, mixed>
     */
    private function resolveViewContext(array $tree): array
    {
        if ($this->targetType === 'section') {
            return ['section' => $this->findSectionRow($tree['sections']), 'article' => null];
        }

        return $this->findArticleWithSection($tree['sections']);
    }

    /**
     * @param  array{document: array<string, mixed>|null, sections: list<array<string, mixed>>}  $tree
     * @return array<string, mixed>|null
     */
    private function findCurrentRow(array $tree): ?array
    {
        $context = $this->resolveViewContext($tree);

        return $this->targetType === 'section' ? $context['section'] : $context['article'];
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return array<string, mixed>|null
     */
    private function findSectionRow(array $sections): ?array
    {
        $matches = array_values(array_filter(
            $sections,
            fn (array $section): bool => ($section['id'] ?? null) === $this->targetId,
        ));

        return $matches[0] ?? null;
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return array{section: array<string, mixed>|null, article: array<string, mixed>|null}
     */
    private function findArticleWithSection(array $sections): array
    {
        foreach ($sections as $section) {
            /** @var list<array<string, mixed>> $articles */
            $articles = $section['articles'] ?? [];
            $match = $this->findMatchingArticle($articles);

            return $match === null ? $this->findRemainingArticle($sections, $section['id'] ?? null) : ['section' => $section, 'article' => $match];
        }

        return ['section' => null, 'article' => null];
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return array{section: array<string, mixed>|null, article: array<string, mixed>|null}
     */
    private function findRemainingArticle(array $sections, mixed $skipSectionId): array
    {
        $rest = array_values(array_filter(
            $sections,
            static fn (array $section): bool => ($section['id'] ?? null) !== $skipSectionId,
        ));

        return $rest === [] ? ['section' => null, 'article' => null] : $this->findArticleWithSection($rest);
    }

    /**
     * @param  list<array<string, mixed>>  $articles
     * @return array<string, mixed>|null
     */
    private function findMatchingArticle(array $articles): ?array
    {
        $matches = array_values(array_filter(
            $articles,
            fn (array $article): bool => ($article['id'] ?? null) === $this->targetId,
        ));

        return $matches[0] ?? null;
    }

    private function runMutation(callable $operation): void
    {
        $this->errorMessage = null;

        try {
            $operation();
            $this->dispatch('content-structure-changed', reload: true);
        } catch (ValidationException|ContentException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }
}
