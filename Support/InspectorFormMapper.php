<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Studeo\Content\Data\BlockData;
use Studeo\Content\Data\CtaBlockData;
use Studeo\Content\Data\EmbedBlockData;
use Studeo\Content\Data\ImageBlockData;
use Studeo\Content\Data\ListBlockData;
use Studeo\Content\Data\TextBlockData;

/**
 * Converts core BlockData DTOs to and from scalar Livewire inspector form arrays.
 */
final class InspectorFormMapper
{
    /**
     * @return array<string, mixed>
     */
    public static function toFormArray(BlockData $block): array
    {
        return match ($block->type) {
            'text' => self::fromText($block->text()),
            'image' => self::fromImage($block->image()),
            'list' => self::fromList($block->list()),
            'cta' => self::fromCta($block->cta()),
            'embed' => self::fromEmbed($block->embed()),
            default => is_array($block->payload) ? $block->payload : [],
        };
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    public static function toUpdatePayload(string $type, array $form): array
    {
        return match ($type) {
            'text' => self::toTextPayload($form),
            'image' => self::toImagePayload($form),
            'list' => self::toListPayload($form),
            'cta' => self::toCtaPayload($form),
            'embed' => self::toEmbedPayload($form),
            default => $form,
        };
    }

    /**
     * @param  array<string, string>  $fields
     * @return array{label: string|null, body: string|null, url: string|null, icon: string|null}
     */
    public static function listItemInput(array $fields): array
    {
        return [
            'label' => self::nullableTrimmed($fields['label'] ?? null),
            'body' => self::nullableTrimmed($fields['body'] ?? null),
            'url' => self::nullableTrimmed($fields['url'] ?? null),
            'icon' => self::nullableTrimmed($fields['icon'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{label: string, body: string, url: string, icon: string}
     */
    public static function editListItemState(array $row): array
    {
        return [
            'label' => (string) ($row['label'] ?? ''),
            'body' => (string) ($row['body'] ?? ''),
            'url' => (string) ($row['url'] ?? ''),
            'icon' => (string) ($row['icon'] ?? ''),
        ];
    }

    public static function clampCoordinate(mixed $value): string
    {
        if (! is_numeric($value)) {
            return '50';
        }

        $clamped = max(0.0, min(100.0, (float) $value));
        $formatted = number_format($clamped, 2, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    }

    /**
     * @return array<string, mixed>
     */
    private static function fromText(?TextBlockData $text): array
    {
        if ($text === null) {
            return ['title' => '', 'format' => 'plain', 'content' => ''];
        }

        return [
            'title' => (string) ($text->title ?? ''),
            'format' => $text->format->value,
            'content' => $text->content,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function fromImage(?ImageBlockData $image): array
    {
        if ($image === null) {
            return [
                'media_ref' => null, 'media_preset' => '', 'preview_url' => null, 'staged_upload_name' => null, 'alt_text' => '',
                'title' => '', 'caption' => '', 'link_url' => '', 'focal_x' => '50',
                'focal_y' => '50', 'frame' => '', 'lightbox' => false,
            ];
        }

        return [
            'media_ref' => $image->mediaRef,
            'media_preset' => (string) ($image->mediaPreset ?? ''),
            'preview_url' => $image->media?->url,
            'staged_upload_name' => null,
            'alt_text' => $image->altText,
            'title' => (string) ($image->title ?? ''),
            'caption' => (string) ($image->caption ?? ''),
            'link_url' => (string) ($image->linkUrl ?? ''),
            'focal_x' => $image->focalX === null ? '50' : self::clampCoordinate($image->focalX),
            'focal_y' => $image->focalY === null ? '50' : self::clampCoordinate($image->focalY),
            'frame' => (string) ($image->frame ?? ''),
            'lightbox' => $image->lightbox,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function fromList(?ListBlockData $list): array
    {
        if ($list === null) {
            return ['title' => '', 'intro' => '', 'outro' => '', 'variant' => 'bullet'];
        }

        return [
            'title' => (string) ($list->title ?? ''),
            'intro' => (string) ($list->intro ?? ''),
            'outro' => (string) ($list->outro ?? ''),
            'variant' => $list->variant,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function fromCta(?CtaBlockData $cta): array
    {
        if ($cta === null) {
            return ['label' => '', 'url' => '/', 'target' => '_self', 'variant' => '', 'icon' => ''];
        }

        return [
            'label' => $cta->label,
            'url' => $cta->url,
            'target' => $cta->target === null ? '_self' : $cta->target->value,
            'variant' => (string) ($cta->variant ?? ''),
            'icon' => (string) ($cta->icon ?? ''),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function fromEmbed(?EmbedBlockData $embed): array
    {
        if ($embed === null) {
            return ['provider' => '', 'reference' => '', 'params_rows' => []];
        }

        $rows = [];

        foreach ($embed->params as $key => $value) {
            $rows[] = ['key' => (string) $key, 'value' => is_scalar($value) ? (string) $value : ''];
        }

        return [
            'provider' => $embed->provider,
            'reference' => (string) ($embed->reference ?? ''),
            'params_rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    private static function toTextPayload(array $form): array
    {
        return [
            'title' => self::nullableTrimmed($form['title'] ?? null),
            'format' => (string) ($form['format'] ?? 'plain'),
            'content' => (string) ($form['content'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    private static function toImagePayload(array $form): array
    {
        return [
            'media_ref' => self::nullableTrimmed($form['media_ref'] ?? null),
            'media_preset' => self::nullableTrimmed($form['media_preset'] ?? null),
            'alt_text' => (string) ($form['alt_text'] ?? ''),
            'title' => self::nullableTrimmed($form['title'] ?? null),
            'caption' => self::nullableTrimmed($form['caption'] ?? null),
            'link_url' => self::nullableTrimmed($form['link_url'] ?? null),
            'focal_x' => self::nullableFloat($form['focal_x'] ?? null),
            'focal_y' => self::nullableFloat($form['focal_y'] ?? null),
            'frame' => self::nullableTrimmed($form['frame'] ?? null),
            'lightbox' => (bool) ($form['lightbox'] ?? false),
        ];
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    private static function toListPayload(array $form): array
    {
        return [
            'title' => self::nullableTrimmed($form['title'] ?? null),
            'intro' => self::nullableTrimmed($form['intro'] ?? null),
            'outro' => self::nullableTrimmed($form['outro'] ?? null),
            'variant' => (string) ($form['variant'] ?? 'bullet'),
        ];
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    private static function toCtaPayload(array $form): array
    {
        return [
            'label' => (string) ($form['label'] ?? ''),
            'url' => (string) ($form['url'] ?? '/'),
            'target' => (string) ($form['target'] ?? '_self'),
            'variant' => self::nullableTrimmed($form['variant'] ?? null),
            'icon' => self::nullableTrimmed($form['icon'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    private static function toEmbedPayload(array $form): array
    {
        $params = [];
        $rows = is_array($form['params_rows'] ?? null) ? $form['params_rows'] : [];

        foreach ($rows as $row) {
            self::appendParamRow($params, $row);
        }

        return [
            'provider' => (string) ($form['provider'] ?? ''),
            'reference' => self::nullableTrimmed($form['reference'] ?? null),
            'params' => $params,
        ];
    }

    /**
     * @param  array<string, string>  $params
     */
    private static function appendParamRow(array &$params, mixed $row): void
    {
        if (! is_array($row)) {
            return;
        }

        $key = self::nullableTrimmed($row['key'] ?? null);

        if ($key !== null) {
            $params[$key] = (string) ($row['value'] ?? '');
        }
    }

    private static function nullableTrimmed(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private static function nullableFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }
}
