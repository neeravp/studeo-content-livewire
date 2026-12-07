<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Illuminate\Http\UploadedFile;
use Studeo\Content\Data\BlockData;

/**
 * Coordinates BlockInspectorDrawer state hydration, media uploads, block saves, and list item refreshes.
 */
final class BlockInspectorCoordinator
{
    public function __construct(
        private readonly BlockStateReader $reader,
        private readonly ContentMutationService $mutations,
        private readonly ListItemMutationService $listItems,
        private readonly BlueprintInspectorPolicy $fieldPolicy,
        private readonly MediaUploadPolicy $uploadPolicy,
    ) {}

    /**
     * @return array{
     *     blockType: string,
     *     form: array<string, mixed>,
     *     listItems: list<array<string, mixed>>,
     *     editableFields: list<string>|null,
     *     listItemEditableFields: list<string>|null
     * }|null
     */
    public function loadBlock(int $documentId, int $blockId, ?string $sectionKey = null): ?array
    {
        if (! $this->reader->canEditBlock($sectionKey, $documentId)) {
            return null;
        }

        $block = $this->reader->findBlock($documentId, $blockId);

        if (! $block instanceof BlockData) {
            return null;
        }

        $list = $block->list();
        $policy = $this->fieldPolicy->resolveForBlock($documentId, $blockId);

        return [
            'blockType' => $block->type,
            'form' => InspectorFormMapper::toFormArray($block),
            'listItems' => $list === null ? [] : $this->reader->flattenListItems($list),
            'editableFields' => $policy['editableFields'],
            'listItemEditableFields' => $policy['listItemEditableFields'],
        ];
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    public function uploadImage(int $documentId, mixed $file, array $form): array
    {
        $preset = is_string($form['media_preset'] ?? null) ? $form['media_preset'] : null;
        $stored = $this->mutations->uploadMediaForDocument($documentId, $file, $preset === '' ? null : $preset);
        $form['media_ref'] = $stored->mediaRef;
        $form['media_preset'] = $stored->preset ?? '';
        $form['preview_url'] = $stored->url;
        $form['staged_upload_name'] = $this->uploadDisplayName($file);

        return $form;
    }

    /**
     * @param  array<string, mixed>  $form
     * @param  list<string>|null  $editableFields
     */
    public function saveBlock(int $documentId, int $blockId, string $blockType, array $form, ?array $editableFields = null): void
    {
        $payload = BlueprintInspectorPolicy::filterPayload(
            InspectorFormMapper::toUpdatePayload($blockType, $form),
            $editableFields,
        );
        $this->mutations->updateBlockPayload($blockId, $payload, $documentId);
    }

    /**
     * @param  array<string, string>  $fields
     * @param  list<string>|null  $listItemEditableFields
     * @return list<array<string, mixed>>
     */
    public function addListItem(int $documentId, int $blockId, array $fields, ?array $listItemEditableFields = null): array
    {
        $input = BlueprintInspectorPolicy::filterPayload(
            InspectorFormMapper::listItemInput($fields),
            $listItemEditableFields,
        );
        $this->listItems->createItem($blockId, $input, $documentId);

        return $this->refreshListItems($documentId, $blockId);
    }

    /**
     * @param  array<string, string>  $fields
     * @param  list<string>|null  $listItemEditableFields
     * @return list<array<string, mixed>>
     */
    public function updateListItem(int $documentId, int $blockId, int $itemId, array $fields, ?array $listItemEditableFields = null): array
    {
        $input = BlueprintInspectorPolicy::filterPayload(
            InspectorFormMapper::listItemInput($fields),
            $listItemEditableFields,
        );
        $this->listItems->updateItem($itemId, $input, $blockId, $documentId);

        return $this->refreshListItems($documentId, $blockId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function applyListAction(int $documentId, int $blockId, string $action, int $itemId): array
    {
        match ($action) {
            'move-up' => $this->listItems->moveItem($blockId, $itemId, 'up', $documentId),
            'move-down' => $this->listItems->moveItem($blockId, $itemId, 'down', $documentId),
            'indent' => $this->listItems->indentItem($blockId, $itemId, $documentId),
            'outdent' => $this->listItems->outdentItem($blockId, $itemId, $documentId),
            'delete' => $this->listItems->deleteItem($itemId, $blockId, $documentId),
            default => null,
        };

        return $this->refreshListItems($documentId, $blockId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function moveListItem(int $documentId, int $blockId, int $itemId, string $direction): array
    {
        $this->listItems->moveItem($blockId, $itemId, $direction, $documentId);

        return $this->refreshListItems($documentId, $blockId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function indentListItem(int $documentId, int $blockId, int $itemId): array
    {
        $this->listItems->indentItem($blockId, $itemId, $documentId);

        return $this->refreshListItems($documentId, $blockId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function outdentListItem(int $documentId, int $blockId, int $itemId): array
    {
        $this->listItems->outdentItem($blockId, $itemId, $documentId);

        return $this->refreshListItems($documentId, $blockId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function deleteListItem(int $documentId, int $blockId, int $itemId): array
    {
        $this->listItems->deleteItem($itemId, $blockId, $documentId);

        return $this->refreshListItems($documentId, $blockId);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, string>|null
     */
    public function findEditState(array $rows, int $itemId): ?array
    {
        $matched = array_values(array_filter(
            $rows,
            static fn (array $row): bool => ($row['id'] ?? null) === $itemId,
        ));

        return $matched === [] ? null : InspectorFormMapper::editListItemState($matched[0]);
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    public function addEmbedParam(array $form): array
    {
        $rows = is_array($form['params_rows'] ?? null) ? $form['params_rows'] : [];
        $rows[] = ['key' => '', 'value' => ''];
        $form['params_rows'] = $rows;

        return $form;
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    public function removeEmbedParam(array $form, int $index): array
    {
        $rows = is_array($form['params_rows'] ?? null) ? $form['params_rows'] : [];
        unset($rows[$index]);
        $form['params_rows'] = array_values($rows);

        return $form;
    }

    /**
     * @param  array{block: list<string>|null, list_item: list<string>|null}  $fieldPolicy
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    public function viewData(
        int $documentId,
        string $blockType,
        array $fieldPolicy,
        BlockRendererRegistry $renderers,
        EmbedViewRegistry $embeds,
        array $form = [],
    ): array {
        $constraints = $this->imageUploadConstraints($blockType, $form);

        return [
            'canUpload' => $this->reader->canUploadMedia($documentId),
            'listMaxDepth' => $this->reader->listMaxDepth(),
            'customEditorView' => $blockType === '' ? null : $renderers->editorViewFor($blockType),
            'embedsEnabled' => $embeds->isEnabled(),
            'presets' => config('content-livewire.presets', []),
            'editableFields' => $fieldPolicy['block'],
            'listItemEditableFields' => $fieldPolicy['list_item'],
            'uploadMaxBytes' => $constraints['max_bytes'],
            'uploadAccept' => $constraints['accept'],
        ];
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array{max_bytes: int, max_kb: int, accept: string}
     */
    private function imageUploadConstraints(string $blockType, array $form): array
    {
        if ($blockType !== 'image') {
            return ['max_bytes' => 0, 'max_kb' => 0, 'accept' => 'image/*'];
        }

        $preset = is_string($form['media_preset'] ?? null) ? $form['media_preset'] : null;

        return $this->uploadPolicy->forPreset($preset);
    }

    private function uploadDisplayName(mixed $file): string
    {
        if (! $file instanceof UploadedFile) {
            return 'Image';
        }

        $name = trim($file->getClientOriginalName());

        return $name === '' ? 'Image' : $name;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function refreshListItems(int $documentId, int $blockId): array
    {
        $block = $this->reader->findBlock($documentId, $blockId);
        $list = $block?->list();

        return $list === null ? [] : $this->reader->flattenListItems($list);
    }
}
