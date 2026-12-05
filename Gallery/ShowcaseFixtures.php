<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Gallery;

use Studeo\Content\Data\ArticleData;
use Studeo\Content\Data\BlockData;
use Studeo\Content\Data\ContentCapabilitiesData;
use Studeo\Content\Data\CtaBlockData;
use Studeo\Content\Data\DocumentData;
use Studeo\Content\Data\ImageBlockData;
use Studeo\Content\Data\ListBlockData;
use Studeo\Content\Data\ListItemData;
use Studeo\Content\Data\ResolvedMediaData;
use Studeo\Content\Data\SectionData;
use Studeo\Content\Data\TextBlockData;
use Studeo\Content\DocumentView;
use Studeo\Content\Enums\CtaTarget;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Enums\TextFormat;
use Studeo\Content\Support\ContentCapabilities;

/**
 * Builds deterministic blueprint archetype DocumentView fixtures for local/testing gallery showcases.
 */
final class ShowcaseFixtures
{
    public static function build(string $slug, string $mediaPrefix): ?DocumentView
    {
        return match ($slug) {
            'fluxnrg' => self::fluxnrg($mediaPrefix),
            'kjkce' => self::kjkce($mediaPrefix),
            'pmctquest' => self::pmctquest(),
            'freeform' => FreeformShowcaseBuilder::build($mediaPrefix),
            default => null,
        };
    }

    private static function fluxnrg(string $mediaPrefix): DocumentView
    {
        $hero = new SectionData(10, 'hero', 0, 'Renewable Energy', 'Clean power engineered for scale', null, null, 'dark', true, [
            new ArticleData(101, 'intro', 0, 'split', null, null, null, null, null, true, [
                new BlockData(1001, 'text', 'main', 'headline', 0, true, new TextBlockData(
                    'FluxNRG Platform',
                    '<p>Grid-ready <strong>microgrids</strong>.</p>',
                    TextFormat::Html,
                    '<p>Grid-ready <strong>microgrids</strong>.</p>',
                )),
                new BlockData(1002, 'image', 'media', 'hero_visual', 0, true, new ImageBlockData(
                    'solar-ref',
                    'hero',
                    'Solar Array',
                    'FluxNRG solar array',
                    'Utility-scale microgrid storage',
                    null,
                    50.0,
                    45.0,
                    'elevated',
                    false,
                    new ResolvedMediaData('solar-ref', 'hero', "{$mediaPrefix}/solar.svg", null, 800, 450, 'image/svg+xml'),
                )),
                new BlockData(1003, 'cta', 'actions', 'primary_cta', 0, true, new CtaBlockData(
                    'Request a Proposal',
                    '/contact',
                    CtaTarget::Self,
                    'primary',
                )),
            ]),
        ]);

        $pillars = new SectionData(11, 'pillars', 1, null, 'Core Capabilities', null, null, null, true, [
            self::fluxnrgPillar(102, 0, 'Grid Storage', "{$mediaPrefix}/pillar.svg"),
            self::fluxnrgPillar(103, 1, 'Microgrid Control', null),
        ]);

        return self::wrapView(1, 'fluxnrg.landing', ContentCapabilities::locked(), [$hero, $pillars]);
    }

    private static function fluxnrgPillar(int $id, int $position, string $heading, ?string $imageUrl): ArticleData
    {
        $media = $imageUrl === null ? null : new ResolvedMediaData('pillar-ref', 'card', $imageUrl, null, 640, 360, 'image/svg+xml');

        return new ArticleData($id, null, $position, 'card', null, null, $heading, null, null, true, [
            new BlockData($id * 10 + 1, 'text', 'default', 'summary', 0, true, new TextBlockData(
                $heading,
                'Modular clean power deployment.',
                TextFormat::Plain,
                '<p>Modular clean power deployment.</p>',
            )),
            new BlockData($id * 10 + 2, 'image', 'default', 'thumbnail', 1, true, new ImageBlockData(
                $media?->mediaRef,
                'card',
                null,
                "{$heading} visual",
                null,
                null,
                50.0,
                50.0,
                null,
                false,
                $media,
            )),
            new BlockData($id * 10 + 3, 'cta', 'default', 'learn_more', 2, true, new CtaBlockData('Explore', '/solutions')),
        ]);
    }

    private static function kjkce(string $mediaPrefix): DocumentView
    {
        $overview = new SectionData(20, 'overview', 0, null, 'Department Overview', null, null, 'institutional', true, [
            new ArticleData(201, 'welcome', 0, 'editorial', null, null, null, null, null, true, [
                new BlockData(2001, 'text', 'default', 'dean_note', 0, true, new TextBlockData(
                    'From the Department',
                    'Foundational **engineering** curriculum.',
                    TextFormat::Markdown,
                    '<p>Foundational <strong>engineering</strong> curriculum.</p>',
                )),
            ]),
        ]);

        $academics = new SectionData(21, 'academics', 1, null, 'Academic Programs', null, null, null, true, [
            new ArticleData(202, 'curriculum', 0, 'two_column', null, null, null, null, null, true, [
                new BlockData(2002, 'list', 'main', 'programs', 0, true, new ListBlockData('Degree Tracks', null, null, 'cards', [
                    new ListItemData(1, null, 0, 'Undergraduate', 'Four-year accredited program.', null, null, [
                        new ListItemData(2, 1, 0, 'Honors Research', null, '/academics/honors', null, []),
                    ]),
                ])),
                new BlockData(2003, 'image', 'media', 'lab_photo', 0, true, new ImageBlockData(
                    'lab-ref',
                    'gallery',
                    'Engineering Lab',
                    'Engineering laboratory',
                    'Robotics and power systems lab',
                    null,
                    52.5,
                    38.0,
                    'bordered',
                    true,
                    new ResolvedMediaData('lab-ref', 'gallery', "{$mediaPrefix}/lab.svg", null, 800, 500, 'image/svg+xml'),
                )),
            ]),
        ]);

        $highlights = new SectionData(22, 'highlights', 2, null, 'Student Highlights', null, null, null, true, [
            new ArticleData(203, null, 0, 'card', null, null, 'Capstone Winners', null, null, true, [
                new BlockData(2004, 'text', 'default', 'story', 0, true, new TextBlockData(
                    null,
                    'National solar telemetry award.',
                    TextFormat::Plain,
                    '<p>National solar telemetry award.</p>',
                )),
            ]),
        ]);

        return self::wrapView(2, 'kjkce.department', ContentCapabilities::locked(), [$overview, $academics, $highlights]);
    }

    private static function pmctquest(): DocumentView
    {
        $overview = new SectionData(30, 'overview', 0, null, 'Quest Tracks Overview', null, null, null, true, [
            new ArticleData(301, 'summary', 0, 'hero', null, null, null, null, null, true, [
                new BlockData(3001, 'text', 'main', 'intro', 0, true, new TextBlockData(
                    'Mission Tracks',
                    'Structured preparation tracks for every cohort.',
                    TextFormat::Plain,
                    '<p>Structured preparation tracks for every cohort.</p>',
                )),
                new BlockData(3002, 'cta', 'actions', 'apply', 0, true, new CtaBlockData(
                    'Apply Now',
                    'https://pmctquest.com/apply',
                    CtaTarget::Blank,
                    'primary',
                )),
            ]),
        ]);

        $tracks = new SectionData(31, 'tracks', 1, null, 'Tracks', null, null, null, true, [
            self::pmctTrack(302, 0, 'Core Cohort', 'CORE', 'intermediate'),
            self::pmctTrack(303, 1, 'Advanced Cohort', 'ADV', 'advanced'),
        ]);

        return self::wrapView(3, 'pmctquest.tracks', ContentCapabilities::locked(), [$overview, $tracks]);
    }

    private static function pmctTrack(int $id, int $position, string $heading, string $code, string $tier): ArticleData
    {
        return new ArticleData($id, null, $position, 'card', null, null, $heading, null, null, true, [
            new BlockData($id * 10 + 1, 'text', 'main', 'title', 0, true, new TextBlockData(
                null,
                "{$heading} curriculum overview.",
                TextFormat::Plain,
                "<p>{$heading} curriculum overview.</p>",
            )),
            new BlockData($id * 10 + 2, 'list', 'main', 'milestones', 1, true, new ListBlockData(null, null, null, 'numbered', [
                new ListItemData($id * 10 + 5, null, 0, 'Foundation Phase', null, null, null, [
                    new ListItemData($id * 10 + 6, $id * 10 + 5, 0, 'Diagnostic Baseline', null, null, null, []),
                ]),
            ])),
            new BlockData($id * 10 + 3, 'resource_badge', 'aside', 'level', 0, true, [
                'code' => $code,
                'tier' => $tier,
            ]),
        ]);
    }

    /**
     * @param  list<SectionData>  $sections
     */
    private static function wrapView(
        int $id,
        string $blueprintKey,
        ContentCapabilities $capabilities,
        array $sections,
    ): DocumentView {
        return new DocumentView(new DocumentData(
            id: $id,
            documentableType: 'showcase',
            documentableId: (string) $id,
            state: DocumentState::Published,
            blueprintKey: $blueprintKey,
            version: 1,
            publishedAt: '2026-11-24T00:00:00Z',
            capabilities: ContentCapabilitiesData::fromCapabilities($capabilities),
            sections: $sections,
        ));
    }
}
