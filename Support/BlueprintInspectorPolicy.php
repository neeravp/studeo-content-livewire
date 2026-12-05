<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\Data\BlockData;
use Studeo\Content\Data\SectionData;
use Studeo\Content\DocumentView;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Queries\GetDocumentViewByIdQuery;
use Studeo\Content\Services\BlueprintFieldPolicyResolver;

/**
 * Resolves blueprint field allowlists for active blocks and filters Livewire inspector payloads.
 */
final class BlueprintInspectorPolicy
{
    public function __construct(
        private readonly GetDocumentViewByIdQuery $documentQuery,
        private readonly ContentActorResolver $actorResolver,
        private readonly BlueprintFieldPolicyResolver $fieldPolicy,
    ) {}

    /**
     * @return array{editableFields: list<string>|null, listItemEditableFields: list<string>|null}
     */
    public function resolveForBlock(int $documentId, int $blockId): array
    {
        $view = $this->loadEditableView($documentId);
        $context = $view === null ? null : $this->locateBlockContext($view, $blockId);

        if ($view === null || $context === null) {
            return ['editableFields' => null, 'listItemEditableFields' => null];
        }

        $blueprintKey = $view->document()->blueprintKey;

        return [
            'editableFields' => $this->fieldPolicy->blockEditableFields(
                $blueprintKey,
                $context['sectionKey'],
                $context['articleKey'],
                $context['blockKey'],
            ),
            'listItemEditableFields' => $this->fieldPolicy->listItemEditableFields(
                $blueprintKey,
                $context['sectionKey'],
                $context['articleKey'],
                $context['blockKey'],
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<string>|null  $allowedFields
     * @return array<string, mixed>
     */
    public static function filterPayload(array $payload, ?array $allowedFields): array
    {
        if ($allowedFields === null) {
            return $payload;
        }

        return array_filter(
            $payload,
            static fn (string $key): bool => in_array($key, $allowedFields, true),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @param  array<string, string>  $fields
     * @param  list<string>|null  $listItemEditableFields
     */
    public static function canCreateListItem(?int $blockId, array $fields, ?array $listItemEditableFields): bool
    {
        if ($blockId === null) {
            return false;
        }

        if ($listItemEditableFields === null || in_array('label', $listItemEditableFields, true)) {
            return trim((string) ($fields['label'] ?? '')) !== '';
        }

        return self::hasAnyAllowedItemValue($fields, $listItemEditableFields);
    }

    private function loadEditableView(int $documentId): ?DocumentView
    {
        $actorId = $this->actorResolver->resolveActorId();

        if ($actorId === null || $actorId === '') {
            return null;
        }

        $view = ($this->documentQuery)($documentId, $actorId, includeHidden: true);

        return $this->isDraftView($view) ? $view : null;
    }

    private function isDraftView(?DocumentView $view): bool
    {
        return $view !== null && $view->document()->state === DocumentState::Draft;
    }

    /**
     * @return array{sectionKey: string|null, articleKey: string|null, blockKey: string|null}|null
     */
    private function locateBlockContext(DocumentView $view, int $blockId): ?array
    {
        foreach ($view->sections() as $section) {
            $match = $this->findBlockInSection($section, $blockId);

            if ($match !== null) {
                return $match;
            }
        }

        return null;
    }

    /**
     * @return array{sectionKey: string|null, articleKey: string|null, blockKey: string|null}|null
     */
    private function findBlockInSection(SectionData $section, int $blockId): ?array
    {
        foreach ($section->articles as $article) {
            $block = $this->findBlockInList($article->blocks, $blockId);

            if ($block !== null) {
                return [
                    'sectionKey' => $section->key,
                    'articleKey' => $article->key,
                    'blockKey' => $block->key,
                ];
            }
        }

        return null;
    }

    /**
     * @param  list<BlockData>  $blocks
     */
    private function findBlockInList(array $blocks, int $blockId): ?BlockData
    {
        foreach ($blocks as $block) {
            if ($block->id === $blockId) {
                return $block;
            }
        }

        return null;
    }

    /**
     * @param  array<string, string>  $fields
     * @param  list<string>  $allowed
     */
    private static function hasAnyAllowedItemValue(array $fields, array $allowed): bool
    {
        foreach ($allowed as $field) {
            if (trim((string) ($fields[$field] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }
}
