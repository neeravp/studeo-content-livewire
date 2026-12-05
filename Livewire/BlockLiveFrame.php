<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Studeo\ContentLivewire\Support\BlockStateReader;

/**
 * Keyed Livewire island wrapping structured blocks in edit mode for in-place updates.
 */
final class BlockLiveFrame extends Component
{
    #[Locked]
    public int $documentId;

    #[Locked]
    public int $blockId;

    #[Locked]
    public ?string $sectionKey = null;

    public bool $preview = false;

    #[On('content-preview-toggled')]
    public function syncPreview(bool $preview): void
    {
        $this->preview = $preview;
    }

    #[On('content-block-updated')]
    public function refreshBlock(int $blockId): void
    {
        // Re-render triggered automatically when matching blockId is updated.
    }

    public function openInspector(): void
    {
        $this->dispatch('content-open-inspector', blockId: $this->blockId, sectionKey: $this->sectionKey);
    }

    public function render(BlockStateReader $reader): View
    {
        $block = $reader->findBlock($this->documentId, $this->blockId);
        $canEdit = $this->canEditFrame($reader);

        /** @var view-string $viewName */
        $viewName = 'content-livewire::livewire.block-live-frame';

        return view($viewName, [
            'resolvedBlock' => $block,
            'canEdit' => $canEdit,
        ]);
    }

    private function canEditFrame(BlockStateReader $reader): bool
    {
        return ! $this->preview && $reader->canEditBlock($this->sectionKey, $this->documentId);
    }
}
