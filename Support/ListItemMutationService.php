<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Studeo\Content\Actions\CreateListItemAction;
use Studeo\Content\Actions\DeleteListItemAction;
use Studeo\Content\Actions\ReorderListItemsAction;
use Studeo\Content\Actions\UpdateListItemAction;
use Studeo\Content\Data\CreateListItemInput;
use Studeo\Content\Data\ReorderListItemsInput;
use Studeo\Content\Data\UpdateListItemInput;
use Studeo\Content\Http\HttpCapabilitiesResolver;
use Studeo\Content\Http\HttpResourceLocator;
use Studeo\Content\Models\ListItem;
use Studeo\Content\Rules\SafeUrlRule;

/**
 * Handles nested ListItem creation, updates, reordering, indent, outdent, and deletion via core Actions.
 */
final class ListItemMutationService
{
    public function __construct(
        private readonly ContentMutationService $mutations,
        private readonly DraftTargetGuard $draftGuard,
        private readonly HttpResourceLocator $locator,
        private readonly HttpCapabilitiesResolver $capabilities,
        private readonly CreateListItemAction $createAction,
        private readonly UpdateListItemAction $updateAction,
        private readonly ReorderListItemsAction $reorderAction,
        private readonly DeleteListItemAction $deleteAction,
        private readonly ValidationFactory $validator,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createItem(int $blockId, array $data, ?int $expectedDocumentId = null): ListItem
    {
        $actorId = $this->mutations->requireActorId();
        $this->validateItemData($data);
        $listBlock = $this->draftGuard->requireDraftListBlock($blockId, $expectedDocumentId);
        $input = CreateListItemInput::fromValidated($data);

        return ($this->createAction)($listBlock, $input, $actorId, $this->capabilities->forListBlock($listBlock));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateItem(
        int $listItemId,
        array $data,
        ?int $expectedBlockId = null,
        ?int $expectedDocumentId = null,
    ): ListItem {
        $actorId = $this->mutations->requireActorId();
        $this->validateItemData($data);
        $item = $this->draftGuard->requireDraftListItem($listItemId, $expectedBlockId, $expectedDocumentId);
        $input = UpdateListItemInput::fromValidated($data);

        return ($this->updateAction)($item, $input, $actorId, $this->capabilities->forListItem($item));
    }

    public function deleteItem(int $listItemId, ?int $expectedBlockId = null, ?int $expectedDocumentId = null): bool
    {
        $actorId = $this->mutations->requireActorId();
        $item = $this->draftGuard->requireDraftListItem($listItemId, $expectedBlockId, $expectedDocumentId);

        return ($this->deleteAction)($item, $actorId, $this->capabilities->forListItem($item));
    }

    public function moveItem(int $blockId, int $listItemId, string $direction, ?int $expectedDocumentId = null): bool
    {
        $actorId = $this->mutations->requireActorId();
        $item = $this->draftGuard->requireDraftListItem($listItemId, $blockId, $expectedDocumentId);
        $reordered = $this->swapSibling($this->siblingIds($item->list_block_id, $item->parent_id), $item->id, $direction);

        if ($reordered === null) {
            return false;
        }

        $listBlock = $this->draftGuard->requireDraftListBlock($blockId, $expectedDocumentId);
        $input = ReorderListItemsInput::fromValidated(['parent_id' => $item->parent_id, 'item_ids' => $reordered]);

        return ($this->reorderAction)($listBlock, $input, $actorId, $this->capabilities->forListBlock($listBlock));
    }

    public function indentItem(int $blockId, int $listItemId, ?int $expectedDocumentId = null): ListItem
    {
        $actorId = $this->mutations->requireActorId();
        $item = $this->draftGuard->requireDraftListItem($listItemId, $blockId, $expectedDocumentId);
        $siblingIds = $this->siblingIds($item->list_block_id, $item->parent_id);
        $index = array_search($item->id, $siblingIds, true);

        if (! is_int($index) || $index === 0) {
            return $item;
        }

        $input = UpdateListItemInput::fromValidated(['parent_id' => $siblingIds[$index - 1]]);

        return ($this->updateAction)($item, $input, $actorId, $this->capabilities->forListItem($item));
    }

    public function outdentItem(int $blockId, int $listItemId, ?int $expectedDocumentId = null): ListItem
    {
        $actorId = $this->mutations->requireActorId();
        $item = $this->draftGuard->requireDraftListItem($listItemId, $blockId, $expectedDocumentId);

        if ($item->parent_id === null) {
            return $item;
        }

        $parent = $this->locator->listItem($item->parent_id);
        $input = UpdateListItemInput::fromValidated(['parent_id' => $parent->parent_id]);

        return ($this->updateAction)($item, $input, $actorId, $this->capabilities->forListItem($item));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateItemData(array $data): void
    {
        $this->validator->make($data, [
            'label' => ['sometimes', 'nullable', 'string', 'max:255'],
            'body' => ['sometimes', 'nullable', 'string'],
            'url' => ['sometimes', 'nullable', 'string', new SafeUrlRule],
            'icon' => ['sometimes', 'nullable', 'string', 'max:100'],
        ])->validate();
    }

    /**
     * @return list<int>
     */
    private function siblingIds(int $listBlockId, ?int $parentId): array
    {
        /** @var list<int> $ids */
        $ids = ListItem::query()
            ->where('list_block_id', $listBlockId)
            ->where('parent_id', $parentId)
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        return $ids;
    }

    /**
     * @param  list<int>  $siblingIds
     * @return list<int>|null
     */
    private function swapSibling(array $siblingIds, int $itemId, string $direction): ?array
    {
        $index = array_search($itemId, $siblingIds, true);
        $targetIndex = $direction === 'up' ? (is_int($index) ? $index - 1 : -1) : (is_int($index) ? $index + 1 : -1);

        if (! $this->canSwap($siblingIds, $index, $targetIndex)) {
            return null;
        }

        /** @var int $index */
        $copy = $siblingIds;
        $copy[$index] = $siblingIds[$targetIndex];
        $copy[$targetIndex] = $siblingIds[$index];

        return array_values($copy);
    }

    /**
     * @param  list<int>  $siblingIds
     */
    private function canSwap(array $siblingIds, int|false $index, int $targetIndex): bool
    {
        return is_int($index) && $targetIndex >= 0 && $targetIndex < count($siblingIds);
    }
}
