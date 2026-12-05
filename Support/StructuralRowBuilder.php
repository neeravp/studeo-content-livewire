<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Studeo\Content\Data\ArticleData;
use Studeo\Content\Data\BlockData;
use Studeo\Content\Data\SectionData;
use Studeo\Content\Enums\ContentAbility;
use Studeo\Content\Services\BlueprintFieldPolicyResolver;

/**
 * Formats scalar-only section, article, and slot row structures for Livewire structural components.
 */
final class StructuralRowBuilder
{
    public function __construct(
        private readonly BlockStructureMutationService $blockService,
        private readonly BlueprintFieldPolicyResolver $fieldPolicy,
    ) {}

    /**
     * @param  array<string, bool>  $abilities
     * @return array<string, mixed>
     */
    public function buildSectionRow(
        ?string $blueprintKey,
        SectionData $section,
        SectionPolicy $policy,
        array $abilities,
        bool $canReorderSections,
        bool $canDeleteSections,
    ): array {
        $caps = $policy->capabilities;
        $articleCount = count($section->articles);
        $atMax = $this->isAtMaxArticles($policy, $articleCount);
        $canAddArticles = $this->canAddSectionArticles($abilities, $caps->canAddArticles);
        $hasEditableFields = $this->hasSectionEditableFields($blueprintKey, $section->key, $caps->canChangeSectionVariant);

        return [
            'id' => $section->id,
            'key' => $section->key,
            'eyebrow' => $section->eyebrow,
            'heading' => $section->heading,
            'subheading' => $section->subheading,
            'variant' => $section->variant,
            'is_visible' => $section->isVisible,
            'is_repeatable' => $policy->isRepeatable,
            'min_articles' => $policy->minArticles,
            'max_articles' => $policy->maxArticles,
            'article_count' => $articleCount,
            'at_max_articles' => $atMax,
            'is_empty_container' => $this->isEmptySectionContainer($section, $policy, $canReorderSections, $canDeleteSections, $canAddArticles),
            'has_editable_fields' => $hasEditableFields,
            'can_edit' => $this->allowsSectionEdit($abilities, $caps->canEditContent, $hasEditableFields),
            'can_toggle_visibility' => $this->allowsSectionVisibility($abilities, $caps->canEditContent, $caps->canToggleVisibility),
            'can_reorder' => $canReorderSections,
            'can_delete' => $canDeleteSections,
            'can_stamp' => $policy->isRepeatable && $canAddArticles && ! $atMax,
            'can_stamp_base' => $policy->isRepeatable && $canAddArticles,
            'can_add_article' => ! $policy->isRepeatable && $canAddArticles,
            'allowed_block_types' => $this->blockService->allowedBlockTypesForSection($blueprintKey, $section->key),
            'articles' => $this->buildArticleRows($blueprintKey, $section, $policy, $abilities),
        ];
    }

    /**
     * @param  array<string, bool>  $abilities
     * @return list<array<string, mixed>>
     */
    private function buildArticleRows(?string $blueprintKey, SectionData $section, SectionPolicy $policy, array $abilities): array
    {
        $rows = [];
        $count = count($section->articles);

        foreach ($section->articles as $article) {
            $rows[] = $this->buildArticleRow($blueprintKey, $section->key, $article, $policy, $abilities, $count);
        }

        return $rows;
    }

    /**
     * @param  array<string, bool>  $abilities
     * @return array<string, mixed>
     */
    private function buildArticleRow(?string $blueprintKey, ?string $sectionKey, ArticleData $article, SectionPolicy $policy, array $abilities, int $articleCount): array
    {
        $caps = $policy->capabilities;
        $canReorder = ($abilities[ContentAbility::ArticleReorder->value] ?? false) && $caps->canReorderArticles;
        $canDeleteBase = ($abilities[ContentAbility::ArticleDelete->value] ?? false) && $caps->canDeleteArticles;
        $canAddBlock = ($abilities[ContentAbility::BlockCreate->value] ?? false) && $caps->canAddBlocks;
        $hasEditableFields = $this->hasArticleEditableFields($blueprintKey, $sectionKey, $article->key, $caps->canChangeArticleLayout);

        return [
            'id' => $article->id,
            'key' => $article->key,
            'layout' => $article->layout,
            'variant' => $article->variant,
            'eyebrow' => $article->eyebrow,
            'heading' => $article->heading,
            'subheading' => $article->subheading,
            'icon' => $article->icon,
            'is_visible' => $article->isVisible,
            'is_empty_container' => $this->isEmptyArticleContainer($article, $policy, $canReorder, $canDeleteBase),
            'has_editable_fields' => $hasEditableFields,
            'can_edit' => $this->allowsArticleEdit($abilities, $caps->canEditContent, $hasEditableFields),
            'can_toggle_visibility' => $this->allowsArticleVisibility($abilities, $caps->canEditContent, $caps->canToggleVisibility),
            'can_reorder' => $canReorder,
            'can_delete_base' => $canDeleteBase,
            'can_delete' => $canDeleteBase && $articleCount > $policy->minArticles,
            'can_add_block' => $canAddBlock,
            'can_reorder_block' => ($abilities[ContentAbility::BlockReorder->value] ?? false) && $caps->canReorderBlocks,
            'can_delete_block' => ($abilities[ContentAbility::BlockDelete->value] ?? false) && $caps->canDeleteBlocks,
            'can_update_block' => ($abilities[ContentAbility::BlockUpdate->value] ?? false) && $caps->canEditContent,
            'slots' => $this->groupSlots($article, $canAddBlock),
        ];
    }

    /**
     * @return array<string, list<array{id: int, type: string, slot: string, key: string|null, is_visible: bool}>>
     */
    private function groupSlots(ArticleData $article, bool $canAddBlock): array
    {
        $slots = [];

        foreach ($article->blocks as $block) {
            $slots[$block->slot][] = $this->formatBlock($block);
        }

        if ($slots === [] && $canAddBlock) {
            $slots['default'] = [];
        }

        return $slots;
    }

    /**
     * @return array{id: int, type: string, slot: string, key: string|null, is_visible: bool}
     */
    private function formatBlock(BlockData $block): array
    {
        return [
            'id' => $block->id,
            'type' => $block->type,
            'slot' => $block->slot,
            'key' => $block->key,
            'is_visible' => $block->isVisible,
        ];
    }

    private function isAtMaxArticles(SectionPolicy $policy, int $articleCount): bool
    {
        return $policy->isRepeatable && $policy->maxArticles !== null && $articleCount >= $policy->maxArticles;
    }

    /**
     * @param  array<string, bool>  $abilities
     */
    private function canAddSectionArticles(array $abilities, bool $capAllows): bool
    {
        return ($abilities[ContentAbility::ArticleCreate->value] ?? false) && $capAllows;
    }

    private function isEmptyArticleContainer(ArticleData $article, SectionPolicy $policy, bool $canReorder, bool $canDeleteBase): bool
    {
        return $article->isVisible
            && ! $this->hasArticleMetadata($article)
            && ! $this->hasArticleStructuralActions($policy, $canReorder, $canDeleteBase);
    }

    private function hasArticleMetadata(ArticleData $article): bool
    {
        return filled($article->eyebrow)
            || filled($article->heading)
            || filled($article->subheading)
            || filled($article->icon);
    }

    private function isEmptySectionContainer(SectionData $section, SectionPolicy $policy, bool $canReorder, bool $canDelete, bool $canAddArticles): bool
    {
        return $section->isVisible
            && ! $this->hasSectionMetadata($section)
            && ! $this->hasSectionStructuralActions($policy, $canReorder, $canDelete, $canAddArticles);
    }

    private function hasSectionMetadata(SectionData $section): bool
    {
        return filled($section->eyebrow)
            || filled($section->heading)
            || filled($section->subheading)
            || filled($section->icon);
    }

    private function hasSectionStructuralActions(SectionPolicy $policy, bool $canReorder, bool $canDelete, bool $canAddArticles): bool
    {
        return $policy->isRepeatable || $canReorder || $canDelete || $canAddArticles;
    }

    private function hasSectionEditableFields(?string $blueprintKey, ?string $sectionKey, bool $canChangeVariant): bool
    {
        $fields = $this->fieldPolicy->sectionEditableFields($blueprintKey, $sectionKey);

        return $fields === null
            || array_intersect(['eyebrow', 'heading', 'subheading', 'icon'], $fields) !== []
            || $this->allowsVariant($canChangeVariant, $fields);
    }

    private function hasArticleEditableFields(?string $blueprintKey, ?string $sectionKey, ?string $articleKey, bool $canChangeLayout): bool
    {
        $fields = $this->fieldPolicy->articleEditableFields($blueprintKey, $sectionKey, $articleKey);

        return $fields === null
            || array_intersect(['eyebrow', 'heading', 'subheading', 'icon', 'variant'], $fields) !== []
            || $this->allowsLayout($canChangeLayout, $fields);
    }

    /**
     * @param  list<string>  $fields
     */
    private function allowsVariant(bool $canChangeVariant, array $fields): bool
    {
        return $canChangeVariant && in_array('variant', $fields, true);
    }

    /**
     * @param  list<string>  $fields
     */
    private function allowsLayout(bool $canChangeLayout, array $fields): bool
    {
        return $canChangeLayout && in_array('layout', $fields, true);
    }

    /**
     * @param  array<string, bool>  $abilities
     */
    private function allowsSectionEdit(array $abilities, bool $canEditContent, bool $hasEditableFields): bool
    {
        return ($abilities[ContentAbility::SectionUpdate->value] ?? false) && $canEditContent && $hasEditableFields;
    }

    /**
     * @param  array<string, bool>  $abilities
     */
    private function allowsSectionVisibility(array $abilities, bool $canEditContent, bool $canToggleVisibility): bool
    {
        return ($abilities[ContentAbility::SectionUpdate->value] ?? false) && $canEditContent && $canToggleVisibility;
    }

    /**
     * @param  array<string, bool>  $abilities
     */
    private function allowsArticleEdit(array $abilities, bool $canEditContent, bool $hasEditableFields): bool
    {
        return ($abilities[ContentAbility::ArticleUpdate->value] ?? false) && $canEditContent && $hasEditableFields;
    }

    /**
     * @param  array<string, bool>  $abilities
     */
    private function allowsArticleVisibility(array $abilities, bool $canEditContent, bool $canToggleVisibility): bool
    {
        return ($abilities[ContentAbility::ArticleUpdate->value] ?? false) && $canEditContent && $canToggleVisibility;
    }

    private function hasArticleStructuralActions(SectionPolicy $policy, bool $canReorder, bool $canDeleteBase): bool
    {
        return $policy->isRepeatable || $canReorder || $canDeleteBase;
    }
}
