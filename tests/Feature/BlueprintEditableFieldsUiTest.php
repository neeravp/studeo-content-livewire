<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Studeo\Content\Actions\CreateDocumentAction;
use Studeo\Content\Actions\SyncDocumentBlueprintAction;
use Studeo\Content\Actions\UpdateSectionAction;
use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\Data\ArticleData;
use Studeo\Content\Data\BlockData;
use Studeo\Content\Data\CreateDocumentInput;
use Studeo\Content\Data\SectionData;
use Studeo\Content\Data\SyncDocumentBlueprintInput;
use Studeo\Content\Data\UpdateSectionInput;
use Studeo\Content\DocumentBlueprint;
use Studeo\Content\DocumentView;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Exceptions\CapabilityViolationException;
use Studeo\Content\Models\CtaBlock;
use Studeo\Content\Models\ImageBlock;
use Studeo\Content\Models\ListBlock;
use Studeo\Content\Models\ListItem;
use Studeo\Content\Models\Section;
use Studeo\Content\Models\TextBlock;
use Studeo\Content\Queries\GetDraftDocumentViewQuery;
use Studeo\Content\Services\BlueprintRegistry;
use Studeo\Content\Support\Blueprints\ArticleBlueprint;
use Studeo\Content\Support\Blueprints\SectionBlueprint;
use Studeo\Content\Support\ContentCapabilities;
use Studeo\ContentLivewire\Livewire\BlockInspectorDrawer;
use Studeo\ContentLivewire\Livewire\DocumentCanvas;
use Studeo\ContentLivewire\Livewire\StructuralActionBar;
use Studeo\ContentLivewire\Livewire\StructuralInspectorDrawer;

function bindEditableUiActor(string $actorId = 'editor-1'): void
{
    app()->bind(ContentActorResolver::class, fn (): ContentActorResolver => new class($actorId) implements ContentActorResolver
    {
        public function __construct(
            private readonly string $actorId,
        ) {}

        public function resolveActorId(): string
        {
            return $this->actorId;
        }
    });
}

function createSyncedUiDraft(string $documentableId, string $blueprintKey = 'test.restricted_ui'): DocumentView
{
    $blueprint = DocumentBlueprint::make($blueprintKey)
        ->capabilities(ContentCapabilities::locked(canToggleVisibility: false))
        ->restrictFieldsToDeclared()
        ->section('hero', static function (SectionBlueprint $section): void {
            $section->article('main', static function (ArticleBlueprint $article): void {
                $article->text('headline', ['content' => 'Initial headline'])
                    ->image('hero_visual', ['media_preset' => 'hero', 'alt_text' => 'Hero visual'])
                    ->cta('primary_cta', ['label' => 'Start', 'url' => '/start'])
                    ->list('highlights', ['title' => 'Highlights', 'items' => [['label' => 'Point 1', 'body' => 'Body 1']]]);
            });
        })
        ->section('about', static function (SectionBlueprint $section): void {
            $section->eyebrow('About')
                ->heading('About heading')
                ->article('body', static function (ArticleBlueprint $article): void {
                    $article->heading('Body heading')
                        ->text('copy', ['content' => 'Body copy']);
                });
        });

    app(BlueprintRegistry::class)->register($blueprint);

    $document = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => $documentableId,
        'blueprint_key' => $blueprintKey,
        'state' => DocumentState::Draft->value,
    ]), 'editor-1');

    app(SyncDocumentBlueprintAction::class)($document, SyncDocumentBlueprintInput::fromValidated([
        'blueprint_key' => $blueprintKey,
    ]), 'editor-1');

    $view = app(GetDraftDocumentViewQuery::class)('page', $documentableId, 'editor-1', includeHidden: true);
    expect($view)->not->toBeNull();

    /** @var DocumentView $view */
    return $view;
}

it('hides visibility toggles when canToggleVisibility is false and suppresses empty section controls', function (): void {
    bindEditableUiActor('editor-1');
    $view = createSyncedUiDraft('restricted-ui-1');
    $docId = $view->document()->id;
    $heroSection = $view->section('hero');
    $aboutSection = $view->section('about');
    $heroArticle = $view->article('hero.main');
    $aboutArticle = $view->article('about.body');
    expect($heroSection)->not->toBeNull()
        ->and($aboutSection)->not->toBeNull()
        ->and($heroArticle)->not->toBeNull()
        ->and($aboutArticle)->not->toBeNull();
    /** @var SectionData $heroSection */
    /** @var SectionData $aboutSection */
    /** @var ArticleData $heroArticle */
    /** @var ArticleData $aboutArticle */

    // Locked visible section with 0 editable fields renders no section bar or visibility toggle.
    Livewire::test(StructuralActionBar::class, [
        'documentId' => $docId,
        'targetType' => 'section',
        'targetId' => $heroSection->id,
    ])
        ->assertDontSee('data-content-section-controls', false)
        ->assertDontSee('data-content-toggle-section-visibility', false)
        ->assertDontSee('data-content-edit-section', false);

    // About section has heading+eyebrow editable, so Edit Section shows, but Hide/Show does not.
    Livewire::test(StructuralActionBar::class, [
        'documentId' => $docId,
        'targetType' => 'section',
        'targetId' => $aboutSection->id,
    ])
        ->assertSee('data-content-section-controls', false)
        ->assertSee('data-content-edit-section', false)
        ->assertDontSee('data-content-toggle-section-visibility', false);

    // Article toggleVisibility is also suppressed.
    Livewire::test(StructuralActionBar::class, [
        'documentId' => $docId,
        'targetType' => 'article',
        'targetId' => $aboutArticle->id,
    ])
        ->assertSee('data-content-article-controls', false)
        ->assertSee('data-content-edit-article', false)
        ->assertDontSee('data-content-toggle-article-visibility', false);

    // Empty hero section is suppressed in DocumentCanvas when hide_empty_section_controls is enabled, and dual-mode Blade respects it too.
    config()->set('content-livewire.editor.hide_empty_section_controls', true);

    Livewire::test(DocumentCanvas::class, ['documentId' => $docId])
        ->assertDontSee('Section: hero')
        ->assertSee('Section: about')
        ->assertDontSee('data-content-toggle-section-visibility', false)
        ->assertDontSee('data-content-toggle-article-visibility', false);

    $html = Blade::render(
        '<x-content::document :view="$view" :editable="true" :hide-empty-section-controls="true"><x-content::section key="hero" /><x-content::section key="about" /></x-content::document>',
        ['view' => $view],
    );
    expect($html)->not->toContain('Section: hero')
        ->and($html)->toContain('Section: about');

    // A hidden empty section still renders its controls so editors can inspect it.
    $heroModel = Section::query()->findOrFail($heroSection->id);
    app(UpdateSectionAction::class)(
        $heroModel,
        UpdateSectionInput::fromValidated(['is_visible' => false]),
        'editor-1',
        ContentCapabilities::locked(canToggleVisibility: true),
    );
    Livewire::test(DocumentCanvas::class, ['documentId' => $docId])
        ->assertSee('Section: hero');

    // Server-side capability rejects visibility mutation even if called directly.
    expect(fn () => app(UpdateSectionAction::class)(
        $heroModel,
        UpdateSectionInput::fromValidated(['is_visible' => true]),
        'editor-1',
        ContentCapabilities::locked(canToggleVisibility: false),
    ))->toThrow(CapabilityViolationException::class);
});

it('filters StructuralInspectorDrawer and BlockInspectorDrawer fields and honors config overrides', function (): void {
    bindEditableUiActor('editor-1');
    $view = createSyncedUiDraft('restricted-ui-2');
    $docId = $view->document()->id;
    $aboutSection = $view->section('about');
    $headline = $view->block('hero.main.headline');
    $heroVisual = $view->block('hero.main.hero_visual');
    $primaryCta = $view->block('hero.main.primary_cta');
    $highlights = $view->block('hero.main.highlights');
    expect($aboutSection)->not->toBeNull()
        ->and($headline)->not->toBeNull()
        ->and($heroVisual)->not->toBeNull()
        ->and($primaryCta)->not->toBeNull()
        ->and($highlights)->not->toBeNull();
    /** @var SectionData $aboutSection */
    /** @var BlockData $headline */
    /** @var BlockData $heroVisual */
    /** @var BlockData $primaryCta */
    /** @var BlockData $highlights */

    // StructuralInspectorDrawer renders only declared eyebrow+heading and hides subheading, icon, variant, layout, is_visible.
    Livewire::test(StructuralInspectorDrawer::class, ['documentId' => $docId])
        ->call('openSection', $aboutSection->id)
        ->assertSee('data-content-structural-eyebrow', false)
        ->assertSee('data-content-structural-heading', false)
        ->assertDontSee('data-content-structural-subheading', false)
        ->assertDontSee('data-content-structural-icon', false)
        ->assertDontSee('data-content-structural-variant', false)
        ->assertDontSee('data-content-structural-visible', false)
        ->set('form.heading', 'Updated About Heading')
        ->call('save')
        ->assertSet('open', false)
        ->assertSet('errorMessage', null);

    expect(Section::query()->findOrFail($aboutSection->id)->heading)->toBe('Updated About Heading');

    // Text block hides Title and Format; shows only Content and saves without BlueprintFieldGuard error.
    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $docId])
        ->call('openBlock', $headline->id, 'hero')
        ->assertSee('Content')
        ->assertDontSee('wire:model="form.title"', false)
        ->assertDontSee('wire:model="form.format"', false)
        ->set('form.content', 'Updated headline copy')
        ->call('saveBlock')
        ->assertSet('open', false)
        ->assertSet('errorMessage', null);

    expect(TextBlock::query()->where('block_id', $headline->id)->first()?->content)->toBe('Updated headline copy');

    // Image block keeps upload, alt_text, focal_x, focal_y; hides media_preset, title, caption, link_url, frame, lightbox.
    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $docId])
        ->call('openBlock', $heroVisual->id, 'hero')
        ->assertSee('data-content-image-upload', false)
        ->assertSee('data-content-image-alt', false)
        ->assertSee('data-content-focal-x', false)
        ->assertSee('data-content-focal-y', false)
        ->assertDontSee('wire:model="form.media_preset"', false)
        ->assertDontSee('wire:model="form.title"', false)
        ->assertDontSee('wire:model="form.caption"', false)
        ->assertDontSee('wire:model="form.link_url"', false)
        ->assertDontSee('wire:model="form.frame"', false)
        ->assertDontSee('wire:model="form.lightbox"', false)
        ->set('form.alt_text', 'Updated hero alt')
        ->call('saveBlock')
        ->assertSet('open', false)
        ->assertSet('errorMessage', null);

    $imageRow = ImageBlock::query()->where('block_id', $heroVisual->id)->first();
    expect($imageRow?->alt_text)->toBe('Updated hero alt')
        ->and($imageRow?->media_preset)->toBe('hero');

    // CTA block hides target, variant, icon when only label & url declared.
    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $docId])
        ->call('openBlock', $primaryCta->id, 'hero')
        ->assertSee('wire:model="form.label"', false)
        ->assertSee('wire:model="form.url"', false)
        ->assertDontSee('wire:model="form.target"', false)
        ->assertDontSee('wire:model="form.variant"', false)
        ->assertDontSee('wire:model="form.icon"', false)
        ->set('form.label', 'Updated CTA')
        ->call('saveBlock')
        ->assertSet('open', false)
        ->assertSet('errorMessage', null);

    expect(CtaBlock::query()->where('block_id', $primaryCta->id)->first()?->label)->toBe('Updated CTA');

    // List block shows only title + item label/body and hides intro/outro/variant + item url/icon.
    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $docId])
        ->call('openBlock', $highlights->id, 'hero')
        ->assertSee('wire:model="form.title"', false)
        ->assertDontSee('wire:model="form.intro"', false)
        ->assertDontSee('wire:model="form.outro"', false)
        ->assertDontSee('wire:model="form.variant"', false)
        ->assertSee('wire:model="newListItem.label"', false)
        ->assertSee('wire:model="newListItem.body"', false)
        ->assertDontSee('wire:model="newListItem.url"', false)
        ->assertDontSee('wire:model="newListItem.icon"', false)
        ->set('newListItem.label', 'Point 2')
        ->set('newListItem.body', 'Body 2')
        ->call('addListItem')
        ->assertSet('errorMessage', null);

    $listId = ListBlock::query()->where('block_id', $highlights->id)->value('id');
    expect(ListItem::query()->where('list_block_id', $listId)->count())->toBe(2);

    // Config override widens CTA block to allow variant without editing blueprint code.
    config()->set('content.blueprints.editable_fields', [
        'test.restricted_ui.hero.main.primary_cta' => ['label', 'url', 'variant'],
    ]);

    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $docId])
        ->call('openBlock', $primaryCta->id, 'hero')
        ->assertSee('wire:model="form.variant"', false)
        ->set('form.variant', 'accent')
        ->call('saveBlock')
        ->assertSet('open', false)
        ->assertSet('errorMessage', null);

    expect(CtaBlock::query()->where('block_id', $primaryCta->id)->first()?->variant)->toBe('accent');
});
