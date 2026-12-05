<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Studeo\Content\Data\ArticleData;
use Studeo\Content\Data\SectionData;

/**
 * Pure scalar form and preset option mapper for section and article structural inspectors.
 */
final class StructuralFormMapper
{
    /**
     * @return array{eyebrow: string, heading: string, subheading: string, icon: string, variant: string, is_visible: bool}
     */
    public static function sectionForm(SectionData $section): array
    {
        return [
            'eyebrow' => $section->eyebrow ?? '',
            'heading' => $section->heading ?? '',
            'subheading' => $section->subheading ?? '',
            'icon' => $section->icon ?? '',
            'variant' => $section->variant ?? '',
            'is_visible' => $section->isVisible,
        ];
    }

    /**
     * @return array{eyebrow: string, heading: string, subheading: string, icon: string, layout: string, variant: string, is_visible: bool}
     */
    public static function articleForm(ArticleData $article): array
    {
        return [
            'eyebrow' => $article->eyebrow ?? '',
            'heading' => $article->heading ?? '',
            'subheading' => $article->subheading ?? '',
            'icon' => $article->icon ?? '',
            'layout' => $article->layout,
            'variant' => $article->variant ?? '',
            'is_visible' => $article->isVisible,
        ];
    }

    /**
     * @param  array<string, mixed>  $form
     * @param  list<string>|null  $editableFields
     * @return array<string, mixed>
     */
    public static function toSectionPayload(
        array $form,
        bool $canChangeVariant,
        ?array $editableFields = null,
        bool $canToggleVisibility = true,
    ): array {
        $payload = [
            'eyebrow' => self::nullableTrimmed($form['eyebrow'] ?? null),
            'heading' => self::nullableTrimmed($form['heading'] ?? null),
            'subheading' => self::nullableTrimmed($form['subheading'] ?? null),
            'icon' => self::nullableTrimmed($form['icon'] ?? null),
        ];

        if ($canChangeVariant) {
            $payload['variant'] = self::nullableTrimmed($form['variant'] ?? null);
        }

        $filtered = BlueprintInspectorPolicy::filterPayload($payload, $editableFields);

        if ($canToggleVisibility) {
            $filtered['is_visible'] = (bool) ($form['is_visible'] ?? true);
        }

        return $filtered;
    }

    /**
     * @param  array<string, mixed>  $form
     * @param  list<string>|null  $editableFields
     * @return array<string, mixed>
     */
    public static function toArticlePayload(
        array $form,
        bool $canChangeLayout,
        ?array $editableFields = null,
        bool $canToggleVisibility = true,
    ): array {
        $payload = [
            'eyebrow' => self::nullableTrimmed($form['eyebrow'] ?? null),
            'heading' => self::nullableTrimmed($form['heading'] ?? null),
            'subheading' => self::nullableTrimmed($form['subheading'] ?? null),
            'icon' => self::nullableTrimmed($form['icon'] ?? null),
            'variant' => self::nullableTrimmed($form['variant'] ?? null),
        ];

        if ($canChangeLayout) {
            $payload['layout'] = self::nullableTrimmed($form['layout'] ?? null) ?? 'default';
        }

        $filtered = BlueprintInspectorPolicy::filterPayload($payload, $editableFields);

        if ($canToggleVisibility) {
            $filtered['is_visible'] = (bool) ($form['is_visible'] ?? true);
        }

        return $filtered;
    }

    /**
     * @param  list<string>  $presets
     * @param  list<string>|null  $allowed
     * @return list<string>
     */
    public static function allowedOptions(array $presets, ?array $allowed): array
    {
        if ($allowed === null) {
            return $presets;
        }

        if ($presets === []) {
            return $allowed;
        }

        return array_values(array_filter(
            $presets,
            static fn (string $option): bool => in_array($option, $allowed, true),
        ));
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>|null
     */
    public static function moveId(array $ids, int $targetId, string $direction): ?array
    {
        $index = array_search($targetId, $ids, true);

        if ($index === false) {
            return null;
        }

        $next = $direction === 'up' ? $index - 1 : $index + 1;

        if ($next < 0 || $next >= count($ids)) {
            return null;
        }

        $reordered = $ids;
        $reordered[$index] = $ids[$next];
        $reordered[$next] = $ids[$index];

        return array_values($reordered);
    }

    private static function nullableTrimmed(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
