<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Studeo\Content\Actions\CreateArticleAction;
use Studeo\Content\Actions\CreateBlockAction;
use Studeo\Content\Actions\CreateDocumentAction;
use Studeo\Content\Actions\CreateSectionAction;
use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\Contracts\ContentAuthorizationContext;
use Studeo\Content\Contracts\ContentAuthorizer;
use Studeo\Content\Data\CreateArticleInput;
use Studeo\Content\Data\CreateBlockInput;
use Studeo\Content\Data\CreateDocumentInput;
use Studeo\Content\Data\CreateSectionInput;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Queries\GetDraftDocumentViewQuery;
use Studeo\Content\Queries\GetPublishedDocumentViewQuery;
use Studeo\ContentLivewire\Livewire\BlockInspectorDrawer;
use Studeo\ContentLivewire\Livewire\BlockLiveFrame;
use Studeo\ContentLivewire\Livewire\InlineTextEditor;
use Studeo\ContentLivewire\Livewire\StructuralActionBar;
use Studeo\ContentLivewire\Livewire\StructuralInspectorDrawer;

it('mounts Livewire editor islands in authorized edit mode and suppresses all editor markup in public and preview modes', function (): void {
    app()->bind(ContentActorResolver::class, fn (): ContentActorResolver => new class implements ContentActorResolver
    {
        public function resolveActorId(): string
        {
            return 'editor-1';
        }
    });

    $doc = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'dual-1',
        'state' => DocumentState::Draft->value,
    ]), 'editor-1');

    $section = app(CreateSectionAction::class)($doc, CreateSectionInput::fromValidated([
        'key' => 'hero',
        'heading' => 'Hero',
    ]), 'editor-1');

    $article = app(CreateArticleAction::class)($section, CreateArticleInput::fromValidated([
        'key' => 'intro',
        'layout' => 'default',
    ]), 'editor-1');

    app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'text',
        'slot' => 'default',
        'key' => 'headline',
        'payload' => ['title' => null, 'content' => 'Dual Mode Copy', 'format' => 'plain'],
    ]), 'editor-1');

    app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'image',
        'slot' => 'default',
        'key' => 'empty_img',
        'payload' => ['alt_text' => ''],
    ]), 'editor-1');

    $view = app(GetDraftDocumentViewQuery::class)('page', 'dual-1', 'editor-1');

    $editHtml = Blade::render('<x-content::document :view="$view" :editable="true" />', ['view' => $view]);
    expect($editHtml)
        ->toContain('data-content-draft-bar')
        ->toContain('data-content-inline-trigger')
        ->toContain('data-content-image-placeholder')
        ->toContain('data-content-inspector-root');

    $previewHtml = Blade::render('<x-content::document :view="$view" :editable="true" :preview="true" />', ['view' => $view]);
    expect($previewHtml)
        ->not()->toContain('data-content-inline-trigger')
        ->not()->toContain('data-content-image-placeholder')
        ->not()->toContain('data-content-inspector-root');

    app()->bind(ContentAuthorizer::class, fn (): ContentAuthorizer => new class implements ContentAuthorizer
    {
        public function allows(ContentAuthorizationContext $context): bool
        {
            return false;
        }
    });

    $deniedHtml = Blade::render('<x-content::document :view="$view" :editable="true" />', ['view' => $view]);
    expect($deniedHtml)
        ->not()->toContain('wire:')
        ->not()->toContain('data-studeo-scope');
});

it('keeps published documents read-only with a draft cue until a draft is started', function (): void {
    app()->bind(ContentActorResolver::class, fn (): ContentActorResolver => new class implements ContentActorResolver
    {
        public function resolveActorId(): string
        {
            return 'editor-1';
        }
    });

    $published = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'published-readonly-1',
        'state' => DocumentState::Published->value,
    ]), 'editor-1');

    $section = app(CreateSectionAction::class)($published, CreateSectionInput::fromValidated([
        'key' => 'hero',
        'heading' => 'Published Hero',
    ]), 'editor-1');

    $article = app(CreateArticleAction::class)($section, CreateArticleInput::fromValidated([
        'key' => 'intro',
        'layout' => 'default',
    ]), 'editor-1');

    $textBlock = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'text',
        'slot' => 'default',
        'key' => 'headline',
        'payload' => ['title' => null, 'content' => 'Published Read-Only Copy', 'format' => 'plain'],
    ]), 'editor-1');

    $imageBlock = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'image',
        'slot' => 'default',
        'key' => 'empty_img',
        'payload' => ['alt_text' => ''],
    ]), 'editor-1');

    $view = app(GetPublishedDocumentViewQuery::class)('page', 'published-readonly-1');
    expect($view)->not->toBeNull();

    $canvasHtml = Blade::render('<x-content::document :view="$view" :editable="true" />', ['view' => $view]);
    expect($canvasHtml)
        ->toContain('Published Read-Only Copy')
        ->toContain('data-content-draft-bar')
        ->toContain('data-content-draft-start')
        ->toContain('data-content-draft-readonly-hint')
        ->not()->toContain('data-content-preview-toggle')
        ->not()->toContain('data-content-inline-trigger')
        ->not()->toContain('data-content-inspect-trigger')
        ->not()->toContain('data-content-image-placeholder')
        ->not()->toContain('data-content-section-controls')
        ->not()->toContain('data-content-article-controls')
        ->not()->toContain('data-content-inspector-root')
        ->not()->toContain('data-content-structural-inspector-root');

    $bespokeHtml = Blade::render(
        '<x-content::document :view="$view" :editable="true"><x-content::section key="hero"><x-content::article path="hero.intro"><x-content::text path="hero.intro.headline" /></x-content::article></x-content::section></x-content::document>',
        ['view' => $view],
    );
    expect($bespokeHtml)
        ->toContain('Published Read-Only Copy')
        ->toContain('data-content-draft-readonly-hint')
        ->not()->toContain('data-content-inline-trigger')
        ->not()->toContain('data-content-section-controls')
        ->not()->toContain('data-content-article-controls');

    Livewire::test(InlineTextEditor::class, [
        'documentId' => $published->id,
        'blockId' => $textBlock->id,
        'sectionKey' => 'hero',
    ])->assertDontSee('data-content-inline-trigger', false)
        ->assertDontSee('data-content-inspect-trigger', false);

    Livewire::test(BlockLiveFrame::class, [
        'documentId' => $published->id,
        'blockId' => $imageBlock->id,
        'sectionKey' => 'hero',
    ])->assertDontSee('data-content-image-placeholder', false)
        ->assertDontSee('data-content-inspect-trigger', false);

    Livewire::test(StructuralActionBar::class, [
        'documentId' => $published->id,
        'targetType' => 'section',
        'targetId' => $section->id,
    ])->assertDontSee('data-content-section-controls', false);

    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $published->id])
        ->call('openBlock', $textBlock->id, 'hero')
        ->assertSet('open', false);

    Livewire::test(StructuralInspectorDrawer::class, ['documentId' => $published->id])
        ->call('openSection', $section->id)
        ->assertSet('open', false);
});
