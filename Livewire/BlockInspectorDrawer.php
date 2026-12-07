<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Studeo\Content\Exceptions\ContentException;
use Studeo\ContentLivewire\Support\BlockInspectorCoordinator;
use Studeo\ContentLivewire\Support\BlockRendererRegistry;
use Studeo\ContentLivewire\Support\BlueprintInspectorPolicy;
use Studeo\ContentLivewire\Support\EmbedViewRegistry;

/**
 * Contextual slide-over Livewire drawer inspecting and saving typed block payloads and nested list items.
 */
final class BlockInspectorDrawer extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $documentId;

    public bool $open = false;

    #[Locked]
    public ?int $blockId = null;

    #[Locked]
    public ?string $sectionKey = null;

    #[Locked]
    public string $blockType = '';

    /** @var array<string, mixed> */
    public array $form = [];

    /** @var array{block: list<string>|null, list_item: list<string>|null} */
    #[Locked]
    public array $fieldPolicy = ['block' => null, 'list_item' => null];

    /** @var list<array<string, mixed>> */
    public array $listItems = [];

    /** @var array<string, string> */
    public array $newListItem = ['label' => '', 'body' => '', 'url' => '', 'icon' => ''];

    public ?int $editingListItemId = null;

    /** @var array<string, string> */
    public array $editListItem = ['label' => '', 'body' => '', 'url' => '', 'icon' => ''];

    public mixed $mediaUpload = null;

    public ?string $errorMessage = null;

    #[On('content-open-inspector')]
    public function openBlock(int $blockId, ?string $sectionKey = null, ?BlockInspectorCoordinator $coordinator = null): void
    {
        $resolved = $coordinator ?? app(BlockInspectorCoordinator::class);
        $this->resetTransientState($blockId, $sectionKey);
        $this->applyLoadedState($resolved->loadBlock($this->documentId, $blockId, $sectionKey));
    }

    #[On('content-preview-toggled')]
    public function closeOnPreview(bool $preview): void
    {
        if ($preview) {
            $this->open = false;
        }
    }

    public function closeDrawer(): void
    {
        $this->reset(['open', 'errorMessage', 'mediaUpload']);
        $this->resetValidation('mediaUpload');
    }

    public function updatedMediaUpload(BlockInspectorCoordinator $coordinator): void
    {
        if ($this->mediaUpload === null) {
            return;
        }

        $this->errorMessage = null;
        $this->resetValidation('mediaUpload');
        unset($this->form['staged_upload_name']);

        try {
            $this->form = $coordinator->uploadImage($this->documentId, $this->mediaUpload, $this->form);
        } catch (ValidationException|ContentException $exception) {
            $this->addError('mediaUpload', $exception->getMessage());
        } finally {
            $this->mediaUpload = null;
        }
    }

    public function saveBlock(BlockInspectorCoordinator $coordinator): void
    {
        if ($this->blockId === null) {
            return;
        }

        $this->errorMessage = null;

        try {
            $coordinator->saveBlock($this->documentId, $this->blockId, $this->blockType, $this->form, $this->fieldPolicy['block']);
            $this->open = false;
            $this->dispatch('content-block-updated', blockId: $this->blockId);
        } catch (ValidationException|ContentException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function addListItem(BlockInspectorCoordinator $coordinator): void
    {
        if (! $this->canCreateListItem()) {
            return;
        }

        $this->runListMutation(function () use ($coordinator): void {
            $this->listItems = $coordinator->addListItem($this->documentId, $this->blockId ?? 0, $this->newListItem, $this->fieldPolicy['list_item']);
            $this->newListItem = ['label' => '', 'body' => '', 'url' => '', 'icon' => ''];
        });
    }

    public function startEditListItem(int $itemId, BlockInspectorCoordinator $coordinator): void
    {
        $state = $coordinator->findEditState($this->listItems, $itemId);

        if ($state !== null) {
            $this->editingListItemId = $itemId;
            $this->editListItem = $state;
        }
    }

    public function cancelEditListItem(): void
    {
        $this->editingListItemId = null;
    }

    public function saveEditListItem(BlockInspectorCoordinator $coordinator): void
    {
        if ($this->editingListItemId === null) {
            return;
        }

        $targetId = $this->editingListItemId;
        $this->runListMutation(function () use ($coordinator, $targetId): void {
            $this->listItems = $coordinator->updateListItem($this->documentId, $this->blockId ?? 0, $targetId, $this->editListItem, $this->fieldPolicy['list_item']);
            $this->editingListItemId = null;
        });
    }

    public function mutateListItem(string $action, int $itemId, BlockInspectorCoordinator $coordinator): void
    {
        $this->runListMutation(function () use ($coordinator, $action, $itemId): void {
            $this->listItems = $coordinator->applyListAction($this->documentId, $this->blockId ?? 0, $action, $itemId);
        });
    }

    public function addEmbedParam(BlockInspectorCoordinator $coordinator): void
    {
        $this->form = $coordinator->addEmbedParam($this->form);
    }

    public function removeEmbedParam(int $index, BlockInspectorCoordinator $coordinator): void
    {
        $this->form = $coordinator->removeEmbedParam($this->form, $index);
    }

    public function render(BlockInspectorCoordinator $coordinator, BlockRendererRegistry $renderers, EmbedViewRegistry $embeds): View
    {
        /** @var view-string $viewName */
        $viewName = 'content-livewire::livewire.block-inspector-drawer';

        return view($viewName, $coordinator->viewData($this->documentId, $this->blockType, $this->fieldPolicy, $renderers, $embeds, $this->form));
    }

    private function canCreateListItem(): bool
    {
        return BlueprintInspectorPolicy::canCreateListItem($this->blockId, $this->newListItem, $this->fieldPolicy['list_item']);
    }

    private function resetTransientState(int $blockId, ?string $sectionKey): void
    {
        $this->reset(['errorMessage', 'mediaUpload', 'editingListItemId', 'fieldPolicy']);
        $this->resetValidation('mediaUpload');
        $this->blockId = $blockId;
        $this->sectionKey = $sectionKey;
    }

    /** @param  array{blockType: string, form: array<string, mixed>, listItems: list<array<string, mixed>>, editableFields: list<string>|null, listItemEditableFields: list<string>|null}|null  $loaded */
    private function applyLoadedState(?array $loaded): void
    {
        if ($loaded === null) {
            $this->open = false;

            return;
        }
        $this->blockType = $loaded['blockType'];
        $this->form = $loaded['form'];
        $this->listItems = $loaded['listItems'];
        $this->fieldPolicy = ['block' => $loaded['editableFields'], 'list_item' => $loaded['listItemEditableFields']];
        $this->open = true;
    }

    private function runListMutation(callable $operation): void
    {
        if ($this->blockId === null) {
            return;
        }
        $this->errorMessage = null;
        try {
            $operation();
            $this->dispatch('content-block-updated', blockId: $this->blockId);
        } catch (ValidationException|ContentException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }
}
