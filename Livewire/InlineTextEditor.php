<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Studeo\Content\Data\BlockData;
use Studeo\Content\Exceptions\ContentException;
use Studeo\ContentLivewire\Support\BlockStateReader;
use Studeo\ContentLivewire\Support\ContentMutationService;

/**
 * In-place Livewire inline editor for TextBlock content with inspector drawer handoff.
 */
final class InlineTextEditor extends Component
{
    #[Locked]
    public int $documentId;

    #[Locked]
    public int $blockId;

    #[Locked]
    public ?string $sectionKey = null;

    public bool $preview = false;

    public bool $editing = false;

    public string $content = '';

    public string $format = 'plain';

    public ?string $title = null;

    public string $renderedHtml = '';

    public ?string $blockKey = null;

    public ?string $errorMessage = null;

    public function mount(BlockStateReader $reader): void
    {
        $this->syncFromBlock($reader);
    }

    #[On('content-preview-toggled')]
    public function syncPreview(bool $preview): void
    {
        $this->preview = $preview;

        if ($preview) {
            $this->editing = false;
        }
    }

    #[On('content-block-updated')]
    public function refreshFromEvent(int $blockId, BlockStateReader $reader): void
    {
        if ($blockId === $this->blockId) {
            $this->syncFromBlock($reader);
        }
    }

    public function startEditing(): void
    {
        $this->errorMessage = null;
        $this->editing = true;
    }

    public function cancelEditing(BlockStateReader $reader): void
    {
        $this->errorMessage = null;
        $this->editing = false;
        $this->syncFromBlock($reader);
    }

    public function save(ContentMutationService $mutations, BlockStateReader $reader): void
    {
        $this->errorMessage = null;

        try {
            $mutations->updateBlockPayload($this->blockId, ['content' => $this->content], $this->documentId);
            $this->syncFromBlock($reader);
            $this->editing = false;
            $this->dispatch('content-block-updated', blockId: $this->blockId);
        } catch (ValidationException|ContentException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function openInspector(): void
    {
        $this->dispatch('content-open-inspector', blockId: $this->blockId, sectionKey: $this->sectionKey);
    }

    public function render(BlockStateReader $reader): View
    {
        $canEdit = $this->canEditText($reader);

        /** @var view-string $viewName */
        $viewName = 'content-livewire::livewire.inline-text-editor';

        return view($viewName, ['canEdit' => $canEdit]);
    }

    private function canEditText(BlockStateReader $reader): bool
    {
        return ! $this->preview && $reader->canEditBlock($this->sectionKey, $this->documentId);
    }

    private function syncFromBlock(BlockStateReader $reader): void
    {
        $block = $reader->findBlock($this->documentId, $this->blockId);

        if (! $block instanceof BlockData) {
            return;
        }

        $text = $block->text();
        $this->blockKey = $block->key;
        $this->title = $text?->title;
        $this->content = $text === null ? '' : $text->content;
        $this->format = $text === null ? 'plain' : $text->format->value;
        $this->renderedHtml = $text === null ? '' : $text->renderedHtml;
    }
}
