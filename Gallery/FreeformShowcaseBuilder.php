<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Gallery;

use Studeo\Content\Data\ArticleData;
use Studeo\Content\Data\BlockData;
use Studeo\Content\Data\ContentCapabilitiesData;
use Studeo\Content\Data\CtaBlockData;
use Studeo\Content\Data\DocumentData;
use Studeo\Content\Data\EmbedBlockData;
use Studeo\Content\Data\ListBlockData;
use Studeo\Content\Data\ListItemData;
use Studeo\Content\Data\SectionData;
use Studeo\Content\Data\TextBlockData;
use Studeo\Content\DocumentView;
use Studeo\Content\Enums\CtaTarget;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Enums\TextFormat;
use Studeo\Content\Support\ContentCapabilities;

/**
 * Builds a composable freeform DocumentView showcasing auto-render, all list variants, and fail-closed guards.
 */
final class FreeformShowcaseBuilder
{
    public static function build(string $mediaPrefix): DocumentView
    {
        $sections = [
            new SectionData(40, 'composable', 0, 'Freeform', 'Composable Document Showcase', 'Rendered automatically without a custom template.', null, null, true, [
                new ArticleData(401, 'list-variants', 0, 'stack', null, null, 'List Variants & Safety', null, null, true, [
                    self::listBlock(4001, 'bullet', 'Bullet List', [new ListItemData(1, null, 0, 'Semantic list item', null, null, null, [])]),
                    self::listBlock(4002, 'numbered', 'Numbered List', [new ListItemData(2, null, 0, 'Ordered step', null, null, null, [])]),
                    self::listBlock(4003, 'key_value', 'Key-Value Specs', [new ListItemData(3, null, 0, 'Protocol', 'HTTPS', null, null, [])]),
                    self::listBlock(4004, 'accordion', 'Accordion FAQ', [new ListItemData(4, null, 0, 'Is public mode clean?', 'Zero editor wrappers or Livewire roots are emitted.', null, null, [])]),
                    self::listBlock(4005, 'cards', 'Cards Grid', [new ListItemData(5, null, 0, 'Documentation', 'Read the architecture spec.', "{$mediaPrefix}/solar.svg", null, [])]),
                    new BlockData(4006, 'cta', 'default', 'cta', 5, true, new CtaBlockData('Back to Gallery', '/content-livewire-gallery', CtaTarget::Self, 'secondary')),
                    new BlockData(4007, 'embed', 'default', 'disabled-embed', 6, true, new EmbedBlockData('youtube', 'demo', [], ['title' => 'Should stay hidden'])),
                    new BlockData(4008, 'text', 'default', 'hidden-note', 7, false, new TextBlockData(null, 'Hidden block should not render', TextFormat::Plain, '<p>Hidden block should not render</p>')),
                ]),
            ]),
            new SectionData(41, 'hidden-section', 1, null, 'Hidden Section Should Not Render', null, null, null, false, []),
        ];

        return new DocumentView(new DocumentData(
            id: 4,
            documentableType: 'showcase',
            documentableId: '4',
            state: DocumentState::Published,
            blueprintKey: null,
            version: 1,
            publishedAt: '2026-11-24T00:00:00Z',
            capabilities: ContentCapabilitiesData::fromCapabilities(ContentCapabilities::freeform()),
            sections: $sections,
        ));
    }

    /**
     * @param  list<ListItemData>  $items
     */
    private static function listBlock(int $id, string $variant, string $title, array $items): BlockData
    {
        return new BlockData(
            id: $id,
            type: 'list',
            slot: 'default',
            key: "list_{$variant}",
            position: $id,
            isVisible: true,
            payload: new ListBlockData($title, null, null, $variant, $items),
        );
    }
}
