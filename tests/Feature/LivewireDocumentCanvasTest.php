<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Studeo\Content\Actions\UpdateArticleAction;
use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\Contracts\ContentAuthorizationContext;
use Studeo\Content\Contracts\ContentAuthorizer;
use Studeo\Content\Data\ArticleData;
use Studeo\Content\Data\SectionData;
use Studeo\Content\Data\UpdateArticleInput;
use Studeo\Content\DocumentView;
use Studeo\Content\Enums\ContentAbility;
use Studeo\Content\Models\Article;
use Studeo\Content\Queries\GetDraftDocumentViewQuery;
use Studeo\ContentLivewire\Livewire\DocumentCanvas;
use Studeo\ContentLivewire\Livewire\StructuralActionBar;
use Studeo\ContentLivewire\Livewire\StructuralInspectorDrawer;
use Studeo\ContentLivewire\Support\StructuralStateReader;

use function Pest\Laravel\get;

function bindCanvasActor(?string $actorId): void
{
    app()->bind(ContentActorResolver::class, fn (): ContentActorResolver => new class($actorId) implements ContentActorResolver
    {
        public function __construct(
            private readonly ?string $actorId,
        ) {}

        public function resolveActorId(): ?string
        {
            return $this->actorId;
        }
    });
}

it('serves repeatable and freeform editor galleries with noindex and clean reset', function (): void {
    bindCanvasActor('editor-1');

    get('/content-livewire-gallery/editor/repeatable')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('data-content-canvas', false)
        ->assertSee('data-content-repeatable-bounds', false);

    get('/content-livewire-gallery/editor/freeform')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('data-content-add-section', false);

    get('/content-livewire-gallery/editor/repeatable?reset=1')
        ->assertRedirect('/content-livewire-gallery/editor/repeatable');
});

it('morphs DocumentCanvas across repeatable stamping, freeform CRUD, allowedBlockTypes, and preview suppression', function (): void {
    bindCanvasActor('editor-1');

    get('/content-livewire-gallery/editor/repeatable')->assertOk();
    $repeatableView = app(GetDraftDocumentViewQuery::class)('gallery-editorial', 'repeatable', 'editor-1', includeHidden: true);
    expect($repeatableView)->not->toBeNull();
    /** @var DocumentView $repeatableView */
    $docId = $repeatableView->document()->id;
    $itemsSection = $repeatableView->section('items');
    $notesSection = $repeatableView->section('notes');
    expect($itemsSection)->not->toBeNull();
    expect($notesSection)->not->toBeNull();
    /** @var SectionData $itemsSection */
    /** @var SectionData $notesSection */
    $notesArticleId = $notesSection->articles[0]->id;

    // DocumentCanvas enforces min/max bounds and filters notes allowedBlockTypes
    $canvas = Livewire::test(DocumentCanvas::class, ['documentId' => $docId])
        ->assertSee('2 / 3')
        ->assertDontSee('data-content-add-section', false)
        ->call('stampArticle', $itemsSection->id)
        ->assertSee('3 / 3');

    $state = app(StructuralStateReader::class)->read($docId);
    expect($state['sections'][1]['at_max_articles'])->toBeTrue()
        ->and($state['sections'][2]['allowed_block_types'])->toBe(['text', 'cta']);

    // Delete back down to 1 article (min=1)
    $articles = $state['sections'][1]['articles'];
    $canvas->call('requestDeleteArticle', $articles[2]['id'])
        ->call('confirmDeleteArticle', $articles[2]['id'])
        ->call('requestDeleteArticle', $articles[1]['id'])
        ->call('confirmDeleteArticle', $articles[1]['id'])
        ->assertSee('1 / 3');

    $afterDelete = app(StructuralStateReader::class)->read($docId);
    expect($afterDelete['sections'][1]['articles'][0]['can_delete'])->toBeFalse();

    // Notes section rejects disallowed image block cleanly
    $canvas->set("newBlockTypes.{$notesArticleId}.default", 'image')
        ->call('addBlock', $notesArticleId, 'default')
        ->assertSee('data-content-canvas-error', false);

    // Preview mode hides all structural controls
    $canvas->dispatch('content-preview-toggled', preview: true)
        ->assertDontSee('data-content-section-controls', false)
        ->assertDontSee('data-content-article-controls', false)
        ->assertDontSee('data-content-add-block-bar', false);

    // StructuralInspectorDrawer updates section & article metadata and visibility
    Livewire::test(StructuralInspectorDrawer::class, ['documentId' => $docId])
        ->call('openSection', $itemsSection->id)
        ->assertSet('open', true)
        ->set('form.heading', 'Updated Repeatable Heading')
        ->set('form.is_visible', false)
        ->call('save')
        ->assertSet('open', false)
        ->assertDispatched('content-structure-updated')
        ->assertDispatched('content-structure-changed');

    $reloaded = app(GetDraftDocumentViewQuery::class)('gallery-editorial', 'repeatable', 'editor-1', includeHidden: true);
    expect($reloaded?->section('items')?->heading)->toBe('Updated Repeatable Heading')
        ->and($reloaded?->section('items')?->isVisible)->toBeFalse();
});

it('supports StructuralActionBar refresh hook in bespoke templates and stays absent in public/preview modes', function (): void {
    bindCanvasActor('editor-1');

    get('/content-livewire-gallery/editor/freeform')->assertOk();
    $freeformView = app(GetDraftDocumentViewQuery::class)('gallery-editorial', 'freeform', 'editor-1', includeHidden: true);
    expect($freeformView)->not->toBeNull();
    /** @var DocumentView $freeformView */
    $docId = $freeformView->document()->id;
    $sectionId = $freeformView->sections()[0]->id;

    Livewire::test(StructuralActionBar::class, [
        'documentId' => $docId,
        'targetType' => 'section',
        'targetId' => $sectionId,
    ])
        ->assertSee('data-content-section-controls', false)
        ->call('toggleVisibility')
        ->assertDispatched('content-structure-changed');

    $bespokePublic = Blade::render(
        '<x-content::document :view="$view" :editable="false"><x-content::section key="details" /></x-content::document>',
        ['view' => $freeformView],
    );

    expect($bespokePublic)
        ->not()->toContain('wire:')
        ->not()->toContain('data-studeo-scope')
        ->not()->toContain('data-content-section-controls');

    // Fail-closed authorizer hides add-section control
    app()->bind(ContentAuthorizer::class, fn (): ContentAuthorizer => new class implements ContentAuthorizer
    {
        public function allows(ContentAuthorizationContext $context): bool
        {
            return $context->ability !== ContentAbility::SectionCreate;
        }
    });

    Livewire::test(DocumentCanvas::class, ['documentId' => $docId])
        ->assertDontSee('data-content-add-section', false);
});

it('hides structural controls only on visible metadata-empty fixed wrapper articles when configured', function (): void {
    bindCanvasActor('editor-1');

    get('/content-livewire-gallery/editor/repeatable')->assertOk();
    $repeatableView = app(GetDraftDocumentViewQuery::class)('gallery-editorial', 'repeatable', 'editor-1', includeHidden: true);
    expect($repeatableView)->not->toBeNull();
    /** @var DocumentView $repeatableView */
    $docId = $repeatableView->document()->id;
    $overviewArticle = $repeatableView->article('overview.intro');
    $repeatableArticle = $repeatableView->section('items')?->articles[0] ?? null;
    $freeformArticle = $repeatableView->article('notes.editorial_notes');
    expect($overviewArticle)->not->toBeNull()
        ->and($repeatableArticle)->not->toBeNull()
        ->and($freeformArticle)->not->toBeNull();
    /** @var ArticleData $overviewArticle */
    /** @var ArticleData $repeatableArticle */
    /** @var ArticleData $freeformArticle */

    // Clear heading on the repeatable article to prove repeatable cards still retain their bar
    app(UpdateArticleAction::class)(
        Article::query()->findOrFail($repeatableArticle->id),
        UpdateArticleInput::fromValidated(['heading' => null]),
        'editor-1',
    );

    $refreshed = app(GetDraftDocumentViewQuery::class)('gallery-editorial', 'repeatable', 'editor-1', includeHidden: true);
    expect($refreshed)->not->toBeNull();

    // Default (false): empty fixed wrapper article shows controls
    Livewire::test(StructuralActionBar::class, [
        'documentId' => $docId,
        'targetType' => 'article',
        'targetId' => $overviewArticle->id,
    ])->assertSee('data-content-article-controls', false);

    // Explicit prop / config true: empty fixed wrapper article bar is suppressed
    Livewire::test(StructuralActionBar::class, [
        'documentId' => $docId,
        'targetType' => 'article',
        'targetId' => $overviewArticle->id,
        'hideEmptyArticleControls' => true,
    ])->assertDontSee('data-content-article-controls', false);

    // Repeatable blank article and freeform metadata-empty article keep their controls
    Livewire::test(StructuralActionBar::class, [
        'documentId' => $docId,
        'targetType' => 'article',
        'targetId' => $repeatableArticle->id,
        'hideEmptyArticleControls' => true,
    ])->assertSee('data-content-article-controls', false);

    Livewire::test(StructuralActionBar::class, [
        'documentId' => $docId,
        'targetType' => 'article',
        'targetId' => $freeformArticle->id,
        'hideEmptyArticleControls' => true,
    ])->assertSee('data-content-article-controls', false);

    // Hidden empty fixed wrapper article still renders its bar so editors can click Show
    app(UpdateArticleAction::class)(
        Article::query()->findOrFail($overviewArticle->id),
        UpdateArticleInput::fromValidated(['is_visible' => false]),
        'editor-1',
    );

    Livewire::test(StructuralActionBar::class, [
        'documentId' => $docId,
        'targetType' => 'article',
        'targetId' => $overviewArticle->id,
        'hideEmptyArticleControls' => true,
    ])->assertSee('data-content-article-controls', false)
        ->assertSee('Show');

    // Restore visibility and verify DocumentCanvas + bespoke <x-content::document> config flag
    app(UpdateArticleAction::class)(
        Article::query()->findOrFail($overviewArticle->id),
        UpdateArticleInput::fromValidated(['is_visible' => true]),
        'editor-1',
    );

    config(['content-livewire.editor.hide_empty_article_controls' => true]);

    Livewire::test(DocumentCanvas::class, ['documentId' => $docId])
        ->assertDontSee('Article: intro')
        ->assertSee('Article: editorial_notes');

    $bespokeSuppressed = Blade::render(
        '<x-content::document :view="$view" :editable="true"><x-content::section key="overview"><x-content::article path="overview.intro" /></x-content::section></x-content::document>',
        ['view' => $refreshed],
    );
    expect($bespokeSuppressed)
        ->toContain('data-content-section-controls')
        ->not()->toContain('data-content-article-controls');
});
