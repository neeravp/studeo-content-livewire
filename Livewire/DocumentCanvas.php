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
 * Live-morphing full-document Livewire canvas for drop-in dual-mode structural authoring.
 */
final class DocumentCanvas extends Component
{
    #[Locked]
    public int $documentId;

    #[Locked]
    public ?bool $hideEmptyArticleControls = null;

    #[Locked]
    public ?bool $hideEmptySectionControls = null;

    public bool $preview = false;

    public ?int $confirmDeleteSectionId = null;

    public ?int $confirmDeleteArticleId = null;

    public ?int $confirmDeleteBlockId = null;

    /** @var array<int, array<string, string>> */
    public array $newBlockTypes = [];

    /** @var array<int, array<string, string>> */
    public array $newEmbedProviders = [];

    public ?string $errorMessage = null;

    #[On('content-preview-toggled')]
    public function syncPreview(bool $preview): void
    {
        $this->preview = $preview;
        $this->resetConfirmations();
    }

    #[On('content-structure-updated')]
    public function refreshCanvas(): void
    {
        $this->errorMessage = null;
    }

    public function openSectionInspector(int $sectionId): void
    {
        $this->dispatch('content-open-structural-inspector', targetType: 'section', targetId: $sectionId);
    }

    public function openArticleInspector(int $articleId): void
    {
        $this->dispatch('content-open-structural-inspector', targetType: 'article', targetId: $articleId);
    }

    public function addSection(SectionArticleMutationService $service, StructuralStateReader $reader): void
    {
        $this->runMutation(function () use ($service, $reader): void {
            $tree = $reader->read($this->documentId);
            $index = count($tree['sections']) + 1;
            $service->createSection($this->documentId, ['heading' => "Section {$index}"]);
        });
    }

    public function toggleSectionVisibility(int $sectionId, bool $visible, SectionArticleMutationService $service): void
    {
        $this->runMutation(fn () => $service->updateSection($sectionId, ['is_visible' => $visible], $this->documentId));
    }

    public function moveSection(int $sectionId, string $direction, StructuralStateReader $reader, SectionArticleMutationService $service): void
    {
        $ids = $reader->reorderedSectionIds($this->documentId, $sectionId, $direction);

        if ($ids !== null) {
            $this->runMutation(fn () => $service->reorderSections($this->documentId, $ids));
        }
    }

    public function requestDeleteSection(int $sectionId): void
    {
        $this->confirmDeleteSectionId = $sectionId;
    }

    public function cancelDeleteSection(): void
    {
        $this->confirmDeleteSectionId = null;
    }

    public function confirmDeleteSection(int $sectionId, SectionArticleMutationService $service): void
    {
        $this->runMutation(function () use ($sectionId, $service): void {
            $service->deleteSection($sectionId, $this->documentId);
            $this->confirmDeleteSectionId = null;
        });
    }

    public function stampArticle(int $sectionId, SectionArticleMutationService $service): void
    {
        $this->runMutation(fn () => $service->stampRepeatableArticle($sectionId, [], $this->documentId));
    }

    public function addArticle(int $sectionId, int $nextNumber, SectionArticleMutationService $service): void
    {
        $this->runMutation(fn () => $service->createArticle($sectionId, [
            'layout' => 'default',
            'heading' => "Article {$nextNumber}",
        ], $this->documentId));
    }

    public function toggleArticleVisibility(int $articleId, bool $visible, SectionArticleMutationService $service): void
    {
        $this->runMutation(fn () => $service->updateArticle($articleId, ['is_visible' => $visible], $this->documentId));
    }

    public function moveArticle(int $articleId, string $direction, StructuralStateReader $reader, SectionArticleMutationService $service): void
    {
        $reordered = $reader->reorderedArticleIds($this->documentId, $articleId, $direction);

        if ($reordered !== null) {
            $this->runMutation(fn () => $service->reorderArticles($reordered['sectionId'], $reordered['ids'], $this->documentId));
        }
    }

    public function requestDeleteArticle(int $articleId): void
    {
        $this->confirmDeleteArticleId = $articleId;
    }

    public function cancelDeleteArticle(): void
    {
        $this->confirmDeleteArticleId = null;
    }

    public function confirmDeleteArticle(int $articleId, SectionArticleMutationService $service): void
    {
        $this->runMutation(function () use ($articleId, $service): void {
            $service->deleteArticle($articleId, $this->documentId);
            $this->confirmDeleteArticleId = null;
        });
    }

    public function addBlock(BlockStructureMutationService $service, int $articleId, string $slot = 'default', string $fallbackType = 'text'): void
    {
        $type = $this->newBlockTypes[$articleId][$slot] ?? $fallbackType;
        $provider = $this->newEmbedProviders[$articleId][$slot] ?? '';

        $this->runMutation(fn () => $service->createBlock($articleId, $type, $slot, $provider, $this->documentId));
    }

    public function toggleBlockVisibility(int $blockId, bool $visible, BlockStructureMutationService $service): void
    {
        $this->runMutation(fn () => $service->toggleBlockVisibility($blockId, $visible, $this->documentId));
    }

    public function moveBlock(int $articleId, string $slot, int $blockId, string $direction, StructuralStateReader $reader, BlockStructureMutationService $service): void
    {
        $ids = $reader->reorderedBlockIds($this->documentId, $articleId, $slot, $blockId, $direction);

        if ($ids !== null) {
            $this->runMutation(fn () => $service->reorderBlocks($articleId, $slot, $ids, $this->documentId));
        }
    }

    public function requestDeleteBlock(int $blockId): void
    {
        $this->confirmDeleteBlockId = $blockId;
    }

    public function cancelDeleteBlock(): void
    {
        $this->confirmDeleteBlockId = null;
    }

    public function confirmDeleteBlock(int $blockId, BlockStructureMutationService $service): void
    {
        $this->runMutation(function () use ($blockId, $service): void {
            $service->deleteBlock($blockId, $this->documentId);
            $this->confirmDeleteBlockId = null;
        });
    }

    public function render(StructuralStateReader $reader): View
    {
        /** @var view-string $viewName */
        $viewName = 'content-livewire::livewire.document-canvas';

        return view($viewName, [
            'tree' => $reader->read($this->documentId),
            'shouldHideEmptyArticleControls' => $this->hideEmptyArticleControls
                ?? (bool) config('content-livewire.editor.hide_empty_article_controls', false),
            'shouldHideEmptySectionControls' => $this->hideEmptySectionControls
                ?? (bool) config('content-livewire.editor.hide_empty_section_controls', false),
        ]);
    }

    private function runMutation(callable $operation): void
    {
        $this->errorMessage = null;

        try {
            $operation();
        } catch (ValidationException|ContentException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    private function resetConfirmations(): void
    {
        $this->confirmDeleteSectionId = null;
        $this->confirmDeleteArticleId = null;
        $this->confirmDeleteBlockId = null;
    }
}
