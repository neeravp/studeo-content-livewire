<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Studeo\BladeUi\SafeUrl;
use Studeo\Content\Data\BlockData;

/**
 * Pure presentation-safe formatting helpers for URLs, image focal coordinates, and list variants.
 */
final class ContentMarkup
{
    /** @var list<string> */
    private const array LIST_VARIANTS = ['bullet', 'numbered', 'key_value', 'accordion', 'cards'];

    public static function safeUrl(?string $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);

        if (! self::isValidTarget($trimmed)) {
            return null;
        }

        return $trimmed;
    }

    public static function focalStyle(?float $x, ?float $y): ?string
    {
        if ($x === null && $y === null) {
            return null;
        }

        $xFormatted = self::formatPercent($x ?? 50.0);
        $yFormatted = self::formatPercent($y ?? 50.0);

        return "object-position: {$xFormatted}% {$yFormatted}%";
    }

    public static function lightboxId(BlockData $block): string
    {
        return "content-lightbox-{$block->id}";
    }

    public static function listVariant(string $variant): string
    {
        return in_array($variant, self::LIST_VARIANTS, true) ? $variant : 'bullet';
    }

    private static function isValidTarget(string $trimmed): bool
    {
        return $trimmed !== ''
            && ! str_starts_with($trimmed, '//')
            && SafeUrl::allows($trimmed);
    }

    private static function formatPercent(float $value): string
    {
        $clamped = max(0.0, min(100.0, $value));
        $formatted = number_format($clamped, 2, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    }
}
