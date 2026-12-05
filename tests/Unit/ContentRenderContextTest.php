<?php

declare(strict_types=1);

use Studeo\Content\Data\ArticleData;
use Studeo\Content\Data\BlockData;
use Studeo\Content\Data\ContentCapabilitiesData;
use Studeo\Content\Data\DocumentData;
use Studeo\Content\Data\SectionData;
use Studeo\Content\Data\TextBlockData;
use Studeo\Content\DocumentView;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Enums\TextFormat;
use Studeo\Content\Support\ContentCapabilities;
use Studeo\ContentLivewire\Support\ContentRenderContext;
use Studeo\ContentLivewire\Support\SectionPolicy;

function makeContextDocumentView(): DocumentView
{
    $visibleBlock = new BlockData(
        id: 101,
        type: 'text',
        slot: 'main',
        key: 'headline',
        position: 0,
        isVisible: true,
        payload: new TextBlockData(null, 'Visible headline', TextFormat::Plain, '<p>Visible headline</p>'),
    );

    $hiddenBlock = new BlockData(
        id: 102,
        type: 'text',
        slot: 'main',
        key: 'hidden_note',
        position: 1,
        isVisible: false,
        payload: new TextBlockData(null, 'Secret draft note', TextFormat::Plain, '<p>Secret draft note</p>'),
    );

    $unkeyedRepeatable = new ArticleData(
        id: 21,
        key: null,
        position: 0,
        layout: 'card',
        variant: null,
        eyebrow: null,
        heading: 'Repeatable Card',
        subheading: null,
        icon: null,
        isVisible: true,
        blocks: [
            new BlockData(103, 'text', 'default', 'summary', 0, true, new TextBlockData(null, 'Card body', TextFormat::Plain, '<p>Card body</p>')),
            new BlockData(104, 'text', 'default', 'secret', 1, false, new TextBlockData(null, 'Hidden card body', TextFormat::Plain, '<p>Hidden card body</p>')),
        ],
    );

    $keyedArticle = new ArticleData(
        id: 20,
        key: 'intro',
        position: 0,
        layout: 'split',
        variant: null,
        eyebrow: null,
        heading: 'Intro',
        subheading: null,
        icon: null,
        isVisible: true,
        blocks: [$visibleBlock, $hiddenBlock],
    );

    $hiddenArticle = new ArticleData(
        id: 22,
        key: 'archived',
        position: 1,
        layout: 'default',
        variant: null,
        eyebrow: null,
        heading: 'Archived',
        subheading: null,
        icon: null,
        isVisible: false,
        blocks: [],
    );

    $hero = new SectionData(10, 'hero', 0, null, 'Hero', null, null, null, true, [$keyedArticle, $hiddenArticle]);
    $pillars = new SectionData(11, 'pillars', 1, null, 'Pillars', null, null, null, true, [$unkeyedRepeatable]);
    $hiddenSection = new SectionData(12, 'secret', 2, null, 'Secret', null, null, null, false, []);

    return new DocumentView(new DocumentData(
        id: 1,
        documentableType: 'page',
        documentableId: '1',
        state: DocumentState::Published,
        blueprintKey: 'fluxnrg.landing',
        version: 1,
        publishedAt: '2026-11-24T00:00:00Z',
        capabilities: ContentCapabilitiesData::fromCapabilities(ContentCapabilities::locked()),
        sections: [$hero, $pillars, $hiddenSection],
    ));
}

it('manages nested document, section, and article stacks and filters hidden nodes publicly', function (): void {
    $context = new ContentRenderContext;
    $view = makeContextDocumentView();
    $policy = new SectionPolicy(ContentCapabilities::repeatableArticles(1, 4), true, 1, 4);

    $context->pushDocument($view, editable: false, preview: false, actorId: null, sectionPolicies: ['pillars' => $policy]);

    expect($context->currentDocument())->toBe($view)
        ->and($context->isEditable())->toBeFalse()
        ->and($context->sectionPolicy('pillars'))->toBe($policy)
        ->and($context->resolveSection(null, 'hero')?->id)->toBe(10)
        ->and($context->resolveSection(null, 'secret'))->toBeNull()
        ->and($context->resolveArticle(null, 'hero.archived', null))->toBeNull();

    $pillars = $view->section('pillars');
    $unkeyed = $pillars?->articles[0];

    $context->pushSection($pillars);
    $context->pushArticle($unkeyed);

    $resolvedBlocks = $context->resolveSlotBlocks('default');

    expect($context->currentSection())->toBe($pillars)
        ->and($context->currentArticle())->toBe($unkeyed)
        ->and($resolvedBlocks)->toHaveCount(1)
        ->and($resolvedBlocks[0]->id)->toBe(103);

    $context->popArticle();
    $context->popSection();

    $dotPathBlocks = $context->resolveSlotBlocks('main', 'hero.intro');
    expect($dotPathBlocks)->toHaveCount(1)
        ->and($dotPathBlocks[0]->id)->toBe(101);

    $context->popDocument();
    expect($context->currentDocument())->toBeNull();
});

it('exposes hidden nodes when editable and not previewing', function (): void {
    $context = new ContentRenderContext;
    $view = makeContextDocumentView();

    $context->pushDocument($view, editable: true, preview: false, actorId: 'editor-1');

    expect($context->isEditable())->toBeTrue()
        ->and($context->resolveSection(null, 'secret')?->id)->toBe(12)
        ->and($context->resolveSlotBlocks('main', 'hero.intro'))->toHaveCount(2);

    $context->popDocument();
});
