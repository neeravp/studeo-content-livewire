<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Gallery;

/**
 * Lists canonical archetype showcases rendered in the local/testing gallery.
 */
final class ShowcaseCatalog
{
    /**
     * @return list<array{slug: string, title: string, blueprintKey: string|null, summary: string}>
     */
    public static function summaries(): array
    {
        return [
            [
                'slug' => 'fluxnrg',
                'title' => 'FluxNRG Landing',
                'blueprintKey' => 'fluxnrg.landing',
                'summary' => 'Fixed hero template with focal-positioned media and unkeyed repeatable pillar articles.',
            ],
            [
                'slug' => 'kjkce',
                'title' => 'KJKCE Department',
                'blueprintKey' => 'kjkce.department',
                'summary' => 'Markdown overview, nested card lists, native dialog lightbox image, and repeatable highlights.',
            ],
            [
                'slug' => 'pmctquest',
                'title' => 'PMCTQuest Tracks',
                'blueprintKey' => 'pmctquest.tracks',
                'summary' => 'External blank-target CTA, nested numbered track lists, and custom resource_badge blocks.',
            ],
            [
                'slug' => 'freeform',
                'title' => 'Freeform Composable Document',
                'blueprintKey' => null,
                'summary' => 'Drop-in auto-rendered document with all five list variants, suppressed hidden nodes, and fail-closed embed.',
            ],
        ];
    }

    /**
     * @return array{slug: string, title: string, blueprintKey: string|null, summary: string}|null
     */
    public static function find(string $slug): ?array
    {
        foreach (self::summaries() as $summary) {
            if ($summary['slug'] === $slug) {
                return $summary;
            }
        }

        return null;
    }
}
