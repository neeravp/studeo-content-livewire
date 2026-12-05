<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\Data\ArticleData;
use Studeo\Content\Data\SectionData;
use Studeo\Content\DocumentView;
use Studeo\Content\Enums\ContentAbility;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Queries\GetDocumentViewByIdQuery;
use Studeo\Content\Services\BlueprintFieldPolicyResolver;

/**
 * Reads fresh DocumentView snapshots into scalar structural trees, inspector forms, and move orders.
 */
final class StructuralStateReader
{
    public function __construct(
        private readonly GetDocumentViewByIdQuery $documentQuery,
        private readonly ContentActorResolver $actorResolver,
        private readonly SectionPolicyResolver $policyResolver,
        private readonly StructuralRowBuilder $rows,
        private readonly ConfigRepository $config,
        private readonly BlueprintFieldPolicyResolver $fieldPolicy,
    ) {}

    /**
     * @return array{document: array<string, mixed>|null, sections: list<array<string, mixed>>}
     */
    public function read(int $documentId): array
    {
        $view = $this->loadEditableView($documentId);

        if ($view === null) {
            return ['document' => null, 'sections' => []];
        }

        return $this->assembleTree($view);
    }

    /**
     * @return array{form: array<string, mixed>, canChangeVariant: bool, canToggleVisibility: bool, editableFields: list<string>|null, variantOptions: list<string>}|null
     */
    public function loadSectionForm(int $documentId, int $sectionId): ?array
    {
        $view = $this->loadEditableView($documentId);
        $section = $view === null ? null : $this->findSectionById($view, $sectionId);

        if ($view === null || $section === null) {
            return null;
        }

        $blueprintKey = $view->document()->blueprintKey;
        $policy = $this->policyResolver->forSection($blueprintKey, $section->key);
        $presets = $this->presetList('section_variants');

        return [
            'form' => StructuralFormMapper::sectionForm($section),
            'canChangeVariant' => $policy->capabilities->canChangeSectionVariant,
            'canToggleVisibility' => $policy->capabilities->canToggleVisibility,
            'editableFields' => $this->fieldPolicy->sectionEditableFields($blueprintKey, $section->key),
            'variantOptions' => StructuralFormMapper::allowedOptions($presets, $policy->capabilities->allowedVariants),
        ];
    }

    /**
     * @return array{form: array<string, mixed>, canChangeLayout: bool, canToggleVisibility: bool, editableFields: list<string>|null, layoutOptions: list<string>, variantOptions: list<string>}|null
     */
    public function loadArticleForm(int $documentId, int $articleId): ?array
    {
        $view = $this->loadEditableView($documentId);
        $match = $view === null ? null : $this->findArticleMatch($view, $articleId);

        if ($view === null || $match === null) {
            return null;
        }

        $blueprintKey = $view->document()->blueprintKey;
        $sectionKey = $match['section']->key;
        $policy = $this->policyResolver->forSection($blueprintKey, $sectionKey);

        return [
            'form' => StructuralFormMapper::articleForm($match['article']),
            'canChangeLayout' => $policy->capabilities->canChangeArticleLayout,
            'canToggleVisibility' => $policy->capabilities->canToggleVisibility,
            'editableFields' => $this->fieldPolicy->articleEditableFields($blueprintKey, $sectionKey, $match['article']->key),
            'layoutOptions' => StructuralFormMapper::allowedOptions($this->presetList('article_layouts'), $policy->capabilities->allowedLayouts),
            'variantOptions' => StructuralFormMapper::allowedOptions($this->presetList('article_variants'), $policy->capabilities->allowedVariants),
        ];
    }

    /**
     * @return list<int>|null
     */
    public function reorderedSectionIds(int $documentId, int $sectionId, string $direction): ?array
    {
        $view = $this->loadEditableView($documentId);

        if ($view === null) {
            return null;
        }

        $ids = array_map(static fn (SectionData $sec): int => $sec->id, $view->sections());

        return StructuralFormMapper::moveId($ids, $sectionId, $direction);
    }

    /**
     * @return array{sectionId: int, ids: list<int>}|null
     */
    public function reorderedArticleIds(int $documentId, int $articleId, string $direction): ?array
    {
        $view = $this->loadEditableView($documentId);
        $match = $view === null ? null : $this->findArticleMatch($view, $articleId);

        if ($match === null) {
            return null;
        }

        $ids = array_map(static fn (ArticleData $art): int => $art->id, $match['section']->articles);
        $moved = StructuralFormMapper::moveId($ids, $articleId, $direction);

        return $moved === null ? null : ['sectionId' => $match['section']->id, 'ids' => $moved];
    }

    /**
     * @return list<int>|null
     */
    public function reorderedBlockIds(int $documentId, int $articleId, string $slot, int $blockId, string $direction): ?array
    {
        $view = $this->loadEditableView($documentId);
        $match = $view === null ? null : $this->findArticleMatch($view, $articleId);

        if ($match === null) {
            return null;
        }

        $ids = array_map(static fn ($block): int => $block->id, $match['article']->blocksInSlot($slot));

        return StructuralFormMapper::moveId($ids, $blockId, $direction);
    }

    private function loadEditableView(int $documentId): ?DocumentView
    {
        $actorId = $this->actorResolver->resolveActorId();

        if ($actorId === null || $actorId === '') {
            return null;
        }

        $view = ($this->documentQuery)($documentId, $actorId, includeHidden: true);

        return $this->isEditableView($view, $actorId) ? $view : null;
    }

    private function isEditableView(?DocumentView $view, string $actorId): bool
    {
        return $view !== null
            && $view->document()->state === DocumentState::Draft
            && $this->policyResolver->canEdit($actorId, $view->document());
    }

    /**
     * @return array{document: array<string, mixed>, sections: list<array<string, mixed>>}
     */
    private function assembleTree(DocumentView $view): array
    {
        $doc = $view->document();
        $actorId = $this->actorResolver->resolveActorId();
        $abilities = $this->policyResolver->abilitiesFor($actorId, $doc);
        $docPolicy = $this->policyResolver->forSection($doc->blueprintKey, null)->capabilities;

        return [
            'document' => [
                'id' => $doc->id,
                'blueprint_key' => $doc->blueprintKey,
                'state' => $doc->state->value,
                'can_add_section' => ($abilities[ContentAbility::SectionCreate->value] ?? false) && $docPolicy->canAddSections,
                'can_reorder_sections' => ($abilities[ContentAbility::SectionReorder->value] ?? false) && $docPolicy->canReorderSections,
                'can_delete_sections' => ($abilities[ContentAbility::SectionDelete->value] ?? false) && $docPolicy->canDeleteSections,
            ],
            'sections' => $this->buildSections($view, $abilities, $docPolicy->canReorderSections, $docPolicy->canDeleteSections),
        ];
    }

    /**
     * @param  array<string, bool>  $abilities
     * @return list<array<string, mixed>>
     */
    private function buildSections(DocumentView $view, array $abilities, bool $docCanReorder, bool $docCanDelete): array
    {
        $blueprintKey = $view->document()->blueprintKey;
        $canReorder = ($abilities[ContentAbility::SectionReorder->value] ?? false) && $docCanReorder;
        $canDelete = ($abilities[ContentAbility::SectionDelete->value] ?? false) && $docCanDelete;
        $built = [];

        foreach ($view->sections() as $section) {
            $policy = $this->policyResolver->forSection($blueprintKey, $section->key);
            $built[] = $this->rows->buildSectionRow($blueprintKey, $section, $policy, $abilities, $canReorder, $canDelete);
        }

        return $built;
    }

    private function findSectionById(DocumentView $view, int $sectionId): ?SectionData
    {
        foreach ($view->sections() as $section) {
            if ($section->id === $sectionId) {
                return $section;
            }
        }

        return null;
    }

    /**
     * @return array{section: SectionData, article: ArticleData}|null
     */
    private function findArticleMatch(DocumentView $view, int $articleId): ?array
    {
        foreach ($view->sections() as $section) {
            $article = $this->findArticleInSection($section, $articleId);
            if ($article !== null) {
                return ['section' => $section, 'article' => $article];
            }
        }

        return null;
    }

    private function findArticleInSection(SectionData $section, int $articleId): ?ArticleData
    {
        foreach ($section->articles as $article) {
            if ($article->id === $articleId) {
                return $article;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function presetList(string $key): array
    {
        $values = $this->config->get("content-livewire.presets.{$key}", []);

        return is_array($values) ? array_values(array_map(strval(...), $values)) : [];
    }
}
