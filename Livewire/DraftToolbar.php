<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Studeo\Content\Exceptions\ContentException;
use Studeo\ContentLivewire\Support\BlockStateReader;
use Studeo\ContentLivewire\Support\ContentMutationService;

/**
 * Sticky Livewire draft lifecycle bar (Start Draft, Preview toggle, Publish, Discard).
 */
final class DraftToolbar extends Component
{
    #[Locked]
    public string $documentableType;

    #[Locked]
    public string $documentableId;

    #[Locked]
    public ?string $blueprintKey = null;

    public bool $hasDraft = false;

    public bool $hasPublished = false;

    public int $version = 1;

    public bool $preview = false;

    #[Locked]
    public bool $reloadOnDraftChange = false;

    public ?string $confirmMode = null;

    public ?string $errorMessage = null;

    public function startDraft(ContentMutationService $mutations): void
    {
        $this->errorMessage = null;

        try {
            $draft = $mutations->startDraft($this->documentableType, $this->documentableId, $this->blueprintKey);
            $this->hasDraft = true;
            $this->version = $draft->version;
            $this->dispatch('content-draft-changed', state: 'draft');
        } catch (ContentException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function togglePreview(): void
    {
        $this->preview = ! $this->preview;
        $this->dispatch('content-preview-toggled', preview: $this->preview);
    }

    public function openConfirm(string $mode): void
    {
        $this->errorMessage = null;
        $this->confirmMode = in_array($mode, ['publish', 'discard'], true) ? $mode : null;
    }

    public function cancelConfirm(): void
    {
        $this->confirmMode = null;
    }

    public function confirmAction(ContentMutationService $mutations): void
    {
        $mode = $this->confirmMode;
        $this->errorMessage = null;

        if ($mode === null) {
            return;
        }

        try {
            $this->executeDraftTransition($mutations, $mode);
            $this->confirmMode = null;
            $this->dispatch('content-draft-changed', state: 'published');
        } catch (ContentException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function render(BlockStateReader $reader): View
    {
        $permissions = $reader->toolbarPermissions($this->documentableType, $this->documentableId);

        /** @var view-string $viewName */
        $viewName = 'content-livewire::livewire.draft-toolbar';

        return view($viewName, ['abilities' => $permissions]);
    }

    private function executeDraftTransition(ContentMutationService $mutations, string $mode): void
    {
        if ($mode === 'publish') {
            $published = $mutations->promoteDraft($this->documentableType, $this->documentableId);
            $this->hasDraft = false;
            $this->hasPublished = true;
            $this->version = $published->version;

            return;
        }

        $mutations->discardDraft($this->documentableType, $this->documentableId);
        $this->hasDraft = false;
    }
}
