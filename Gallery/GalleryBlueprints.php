<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Gallery;

use Studeo\Content\DocumentBlueprint;
use Studeo\Content\Enums\TextFormat;
use Studeo\Content\Services\BlueprintRegistry;
use Studeo\Content\Support\Blueprints\ArticleBlueprint;
use Studeo\Content\Support\Blueprints\SectionBlueprint;
use Studeo\Content\Support\ContentCapabilities;

/**
 * Registers local/testing blueprint definitions used by interactive gallery editor showcases.
 */
final class GalleryBlueprints
{
    public const string REPEATABLE_KEY = 'gallery.repeatable';

    public static function register(BlueprintRegistry $registry): void
    {
        if ($registry->has(self::REPEATABLE_KEY)) {
            return;
        }

        $registry->register(self::repeatableBlueprint());
    }

    private static function repeatableBlueprint(): DocumentBlueprint
    {
        return DocumentBlueprint::make(self::REPEATABLE_KEY)
            ->capabilities(ContentCapabilities::locked())
            ->section('overview', static function (SectionBlueprint $section): void {
                $section->heading('Repeatable Showcase')
                    ->subheading('Locked overview paired with a min/max repeatable card section.')
                    ->article('intro', static function (ArticleBlueprint $article): void {
                        $article->layout('default')
                            ->block('text', 'summary', [
                                'title' => 'Blueprint Overview',
                                'content' => '<p>Overview summary copy.</p>',
                                'format' => TextFormat::Html->value,
                            ]);
                    });
            })
            ->section('items', static function (SectionBlueprint $section): void {
                $section->heading('Repeatable Items')
                    ->repeatableArticle(static function (ArticleBlueprint $article): void {
                        $article->layout('card')
                            ->heading('Repeatable Item')
                            ->block('text', 'summary', [
                                'title' => null,
                                'content' => 'New repeatable item.',
                                'format' => TextFormat::Plain->value,
                            ])
                            ->block('cta', 'link', [
                                'label' => 'Details',
                                'url' => '/details',
                                'target' => '_self',
                            ]);
                    }, min: 1, max: 3);
            })
            ->section('notes', static function (SectionBlueprint $section): void {
                $section->heading('Editorial Notes')
                    ->capabilities(ContentCapabilities::freeform(allowedBlockTypes: ['text', 'cta']))
                    ->article('editorial_notes', static function (ArticleBlueprint $article): void {
                        $article->layout('default')
                            ->block('text', 'note', [
                                'title' => 'Allowed Block Types',
                                'content' => 'This section permits only text and CTA blocks.',
                                'format' => TextFormat::Plain->value,
                            ]);
                    });
            });
    }
}
