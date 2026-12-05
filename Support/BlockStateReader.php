<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\Data\ArticleData;
use Studeo\Content\Data\BlockData;
use Studeo\Content\Data\ListBlockData;
use Studeo\Content\Data\ListItemData;
use Studeo\Content\DocumentView;
use Studeo\Content\Enums\ContentAbility;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Queries\GetDocumentViewByIdQuery;

/**
 * Queries fresh block DTOs, permission flags, and scalar list-item trees for Livewire islands.
 */
final class BlockStateReader
{
    public function __construct(
        private readonly GetDocumentViewByIdQuery $documentQuery,
        private readonly ContentActorResolver $actorResolver,
        private readonly SectionPolicyResolver $policyResolver,
        private readonly ConfigRepository $config,
    ) {}

    public function findBlock(int $documentId, int $blockId): ?BlockData
    {
        $view = $this->loadDocument($documentId);

        if ($view === null) {
            return null;
        }

        return $this->searchSections($view, $blockId);
    }

    public function canEditBlock(?string $sectionKey, int $documentId): bool
    {
        $actorId = $this->actorResolver->resolveActorId();
        $view = $this->loadDocument($documentId);

        if (! $this->hasEditableDocument($actorId, $view)) {
            return false;
        }

        /** @var string $actorId */
        /** @var DocumentView $view */
        $abilities = $this->policyResolver->abilitiesFor($actorId, $view->document());

        if (($abilities[ContentAbility::BlockUpdate->value] ?? false) !== true) {
            return false;
        }

        return $this->sectionAllowsContentEdits($view, $sectionKey);
    }

    public function canUploadMedia(int $documentId): bool
    {
        $actorId = $this->actorResolver->resolveActorId();
        $view = $this->loadDocument($documentId);

        if (! $this->hasEditableDocument($actorId, $view)) {
            return false;
        }

        /** @var string $actorId */
        /** @var DocumentView $view */
        $abilities = $this->policyResolver->abilitiesFor($actorId, $view->document());

        return ($abilities[ContentAbility::MediaUpload->value] ?? false) === true;
    }

    /**
     * @return array{can_create: bool, can_publish: bool, can_discard: bool}
     */
    public function toolbarPermissions(string $documentableType, string $documentableId): array
    {
        $actorId = $this->actorResolver->resolveActorId();
        $subject = ['documentable_type' => $documentableType, 'documentable_id' => $documentableId];
        $abilities = $this->policyResolver->abilitiesFor($actorId, $subject);

        return [
            'can_create' => $abilities[ContentAbility::DocumentCreate->value] ?? false,
            'can_publish' => $abilities[ContentAbility::DocumentPublish->value] ?? false,
            'can_discard' => $abilities[ContentAbility::DocumentDiscardDraft->value] ?? false,
        ];
    }

    public function listMaxDepth(): int
    {
        $configured = $this->config->get('content.lists.max_depth', 5);

        return is_numeric($configured) ? max(1, (int) $configured) : 5;
    }

    /**
     * @return list<array{
     *     id: int,
     *     parent_id: int|null,
     *     depth: int,
     *     label: string|null,
     *     body: string|null,
     *     url: string|null,
     *     icon: string|null,
     *     can_move_up: bool,
     *     can_move_down: bool,
     *     can_indent: bool,
     *     can_outdent: bool
     * }>
     */
    public function flattenListItems(ListBlockData $list): array
    {
        $rows = [];
        $this->appendSiblingRows($list->items, 0, $this->listMaxDepth(), $rows);

        return $rows;
    }

    private function loadDocument(int $documentId): ?DocumentView
    {
        $actorId = $this->actorResolver->resolveActorId();

        return ($this->documentQuery)($documentId, $actorId, includeHidden: true);
    }

    private function searchSections(DocumentView $view, int $blockId): ?BlockData
    {
        foreach ($view->sections() as $section) {
            $match = $this->searchArticles($section->articles, $blockId);

            if ($match !== null) {
                return $match;
            }
        }

        return null;
    }

    /**
     * @param  list<ArticleData>  $articles
     */
    private function searchArticles(array $articles, int $blockId): ?BlockData
    {
        foreach ($articles as $article) {
            $match = $this->findInBlocks($article->blocks, $blockId);

            if ($match !== null) {
                return $match;
            }
        }

        return null;
    }

    /**
     * @param  list<BlockData>  $blocks
     */
    private function findInBlocks(array $blocks, int $blockId): ?BlockData
    {
        foreach ($blocks as $block) {
            if ($block->id === $blockId) {
                return $block;
            }
        }

        return null;
    }

    private function hasEditableDocument(?string $actorId, ?DocumentView $view): bool
    {
        return $actorId !== null
            && $actorId !== ''
            && $view !== null
            && $view->document()->state === DocumentState::Draft
            && $this->policyResolver->canEdit($actorId, $view->document());
    }

    private function sectionAllowsContentEdits(DocumentView $view, ?string $sectionKey): bool
    {
        $policy = $this->policyResolver->forSection($view->document()->blueprintKey, $sectionKey);

        return $policy->capabilities->canEditContent;
    }

    /**
     * @param  list<ListItemData>  $items
     * @param  list<array{
     *     id: int,
     *     parent_id: int|null,
     *     depth: int,
     *     label: string|null,
     *     body: string|null,
     *     url: string|null,
     *     icon: string|null,
     *     can_move_up: bool,
     *     can_move_down: bool,
     *     can_indent: bool,
     *     can_outdent: bool
     * }>  $rows
     */
    private function appendSiblingRows(array $items, int $depth, int $maxDepth, array &$rows): void
    {
        $count = count($items);

        foreach ($items as $index => $item) {
            $rows[] = $this->formatItemRow($item, $depth, $index, $count, $maxDepth);
            $this->appendSiblingRows($item->children, $depth + 1, $maxDepth, $rows);
        }
    }

    /**
     * @return array{
     *     id: int,
     *     parent_id: int|null,
     *     depth: int,
     *     label: string|null,
     *     body: string|null,
     *     url: string|null,
     *     icon: string|null,
     *     can_move_up: bool,
     *     can_move_down: bool,
     *     can_indent: bool,
     *     can_outdent: bool
     * }
     */
    private function formatItemRow(ListItemData $item, int $depth, int $index, int $count, int $maxDepth): array
    {
        return [
            'id' => $item->id,
            'parent_id' => $item->parentId,
            'depth' => $depth,
            'label' => $item->label,
            'body' => $item->body,
            'url' => $item->url,
            'icon' => $item->icon,
            'can_move_up' => $index > 0,
            'can_move_down' => $index < ($count - 1),
            'can_indent' => $this->canIndentItem($item, $depth, $index, $maxDepth),
            'can_outdent' => $item->parentId !== null,
        ];
    }

    private function canIndentItem(ListItemData $item, int $depth, int $index, int $maxDepth): bool
    {
        return $index > 0 && ($depth + 1 + $this->subtreeHeight($item)) < $maxDepth;
    }

    private function subtreeHeight(ListItemData $item): int
    {
        if ($item->children === []) {
            return 0;
        }

        $heights = array_map(fn (ListItemData $child): int => 1 + $this->subtreeHeight($child), $item->children);

        return max($heights);
    }
}
