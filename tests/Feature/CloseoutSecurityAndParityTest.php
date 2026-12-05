<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Studeo\Content\Actions\CreateArticleAction;
use Studeo\Content\Actions\CreateBlockAction;
use Studeo\Content\Actions\CreateDocumentAction;
use Studeo\Content\Actions\CreateListItemAction;
use Studeo\Content\Actions\CreateSectionAction;
use Studeo\Content\Actions\SyncDocumentBlueprintAction;
use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\Contracts\ContentAuthorizationContext;
use Studeo\Content\Contracts\ContentAuthorizer;
use Studeo\Content\Data\CreateArticleInput;
use Studeo\Content\Data\CreateBlockInput;
use Studeo\Content\Data\CreateDocumentInput;
use Studeo\Content\Data\CreateListItemInput;
use Studeo\Content\Data\CreateSectionInput;
use Studeo\Content\Data\SyncDocumentBlueprintInput;
use Studeo\Content\Enums\ContentAbility;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Enums\TextFormat;
use Studeo\Content\Exceptions\CapabilityViolationException;
use Studeo\Content\Exceptions\ContentNotFoundException;
use Studeo\Content\Exceptions\StateConflictException;
use Studeo\Content\Models\Block;
use Studeo\Content\Models\Document;
use Studeo\Content\Models\ImageBlock;
use Studeo\Content\Models\ListBlock;
use Studeo\Content\Models\ListItem;
use Studeo\Content\Models\Section;
use Studeo\Content\Models\TextBlock;
use Studeo\Content\Queries\GetDraftDocumentViewQuery;
use Studeo\Content\Services\BlueprintRegistry;
use Studeo\Content\Services\PhpBlueprintLoader;
use Studeo\ContentLivewire\Livewire\BlockInspectorDrawer;
use Studeo\ContentLivewire\Livewire\BlockLiveFrame;
use Studeo\ContentLivewire\Livewire\DocumentCanvas;
use Studeo\ContentLivewire\Livewire\DraftToolbar;
use Studeo\ContentLivewire\Livewire\InlineTextEditor;
use Studeo\ContentLivewire\Livewire\StructuralActionBar;
use Studeo\ContentLivewire\Livewire\StructuralInspectorDrawer;
use Studeo\ContentLivewire\Support\BlockStructureMutationService;
use Studeo\ContentLivewire\Support\ContentMarkup;
use Studeo\ContentLivewire\Support\ContentMutationService;
use Studeo\ContentLivewire\Support\ListItemMutationService;
use Studeo\ContentLivewire\Support\SectionArticleMutationService;

function bindCloseoutLivewireActor(?string $actorId): void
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

function denyCloseoutLivewireAbilities(ContentAbility ...$denied): void
{
    app()->bind(ContentAuthorizer::class, fn (): ContentAuthorizer => new class($denied) implements ContentAuthorizer
    {
        /**
         * @param  array<int|string, ContentAbility>  $denied
         */
        public function __construct(
            private readonly array $denied,
        ) {}

        public function allows(ContentAuthorizationContext $context): bool
        {
            return ! in_array($context->ability, $this->denied, true);
        }
    });
}

it('fails closed with 403 on mid-session capability revocation across all Livewire components without mutating data', function (): void {
    Storage::fake('public');
    bindCloseoutLivewireActor('editor-1');

    $published = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'lw-revoke-1',
        'state' => DocumentState::Published->value,
    ]), 'editor-1');

    $draft = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'lw-revoke-1',
        'state' => DocumentState::Draft->value,
    ]), 'editor-1');

    $section = app(CreateSectionAction::class)($draft, CreateSectionInput::fromValidated([
        'key' => 'hero',
        'heading' => 'Original Section',
    ]), 'editor-1');

    $article = app(CreateArticleAction::class)($section, CreateArticleInput::fromValidated([
        'key' => 'lead',
        'layout' => 'default',
        'heading' => 'Original Article',
    ]), 'editor-1');

    $textBlock = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'text',
        'slot' => 'default',
        'key' => 'copy',
        'payload' => ['title' => 'Title', 'content' => 'Original text', 'format' => 'plain'],
    ]), 'editor-1');

    $imageBlock = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'image',
        'slot' => 'default',
        'key' => 'photo',
        'payload' => ['alt_text' => 'Photo'],
    ]), 'editor-1');

    // Mount all components while authorized (separate instances per 403 assertion so snapshots stay valid)
    $toolbarPublish = Livewire::test(DraftToolbar::class, [
        'documentableType' => 'page',
        'documentableId' => 'lw-revoke-1',
        'hasDraft' => true,
        'hasPublished' => true,
        'version' => 1,
    ])->call('openConfirm', 'publish');
    $toolbarDiscard = Livewire::test(DraftToolbar::class, [
        'documentableType' => 'page',
        'documentableId' => 'lw-revoke-1',
        'hasDraft' => true,
        'hasPublished' => true,
        'version' => 1,
    ])->call('openConfirm', 'discard');
    $inline = Livewire::test(InlineTextEditor::class, [
        'documentId' => $draft->id,
        'blockId' => $textBlock->id,
        'sectionKey' => 'hero',
    ])->call('startEditing')->set('content', 'Tampered copy');
    $canvasInstances = array_map(
        fn (): mixed => Livewire::test(DocumentCanvas::class, ['documentId' => $draft->id]),
        range(1, 9),
    );
    $actionBarToggle = Livewire::test(StructuralActionBar::class, [
        'documentId' => $draft->id,
        'targetType' => 'section',
        'targetId' => $section->id,
    ]);
    $actionBarDelete = Livewire::test(StructuralActionBar::class, [
        'documentId' => $draft->id,
        'targetType' => 'section',
        'targetId' => $section->id,
    ]);
    $structDrawer = Livewire::test(StructuralInspectorDrawer::class, ['documentId' => $draft->id])
        ->call('openSection', $section->id)
        ->set('form.heading', 'Tampered Section');

    // Mid-session: revoke publish, discard, structural & block/media abilities (keep view_draft)
    denyCloseoutLivewireAbilities(
        ContentAbility::DocumentPublish,
        ContentAbility::DocumentDiscardDraft,
        ContentAbility::SectionCreate,
        ContentAbility::SectionUpdate,
        ContentAbility::SectionReorder,
        ContentAbility::SectionDelete,
        ContentAbility::ArticleCreate,
        ContentAbility::ArticleUpdate,
        ContentAbility::ArticleReorder,
        ContentAbility::ArticleDelete,
        ContentAbility::BlockCreate,
        ContentAbility::BlockUpdate,
        ContentAbility::BlockReorder,
        ContentAbility::BlockDelete,
        ContentAbility::MediaUpload,
    );

    $toolbarPublish->call('confirmAction')->assertForbidden();
    $toolbarDiscard->call('confirmAction')->assertForbidden();
    $inline->call('save')->assertForbidden();

    $canvasInstances[0]->call('addSection')->assertForbidden();
    $canvasInstances[1]->call('toggleSectionVisibility', $section->id, false)->assertForbidden();
    $canvasInstances[2]->call('addArticle', $section->id, 2)->assertForbidden();
    $canvasInstances[3]->call('toggleArticleVisibility', $article->id, false)->assertForbidden();
    $canvasInstances[4]->call('addBlock', $article->id, 'default', 'text')->assertForbidden();
    $canvasInstances[5]->call('toggleBlockVisibility', $textBlock->id, false)->assertForbidden();
    $canvasInstances[6]->call('confirmDeleteBlock', $textBlock->id)->assertForbidden();
    $canvasInstances[7]->call('confirmDeleteArticle', $article->id)->assertForbidden();
    $canvasInstances[8]->call('confirmDeleteSection', $section->id)->assertForbidden();

    $actionBarToggle->call('toggleVisibility')->assertForbidden();
    $actionBarDelete->call('confirmDeleteTarget')->assertForbidden();
    $structDrawer->call('save')->assertForbidden();

    // BlockInspectorDrawer refuses to open when BlockUpdate is denied, and hides file upload when MediaUpload is denied
    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $draft->id])
        ->call('openBlock', $imageBlock->id, 'hero')
        ->assertSet('open', false);

    denyCloseoutLivewireAbilities(ContentAbility::MediaUpload);
    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $draft->id])
        ->call('openBlock', $imageBlock->id, 'hero')
        ->assertSet('open', true)
        ->assertDontSee('data-content-image-upload', false)
        ->assertSee('Media uploads are not permitted for your account.');

    expect(Document::query()->whereKey($draft->id)->exists())->toBeTrue()
        ->and(Document::query()->whereKey($published->id)->exists())->toBeTrue()
        ->and(Section::query()->whereKey($section->id)->firstOrFail()->heading)->toBe('Original Section')
        ->and(TextBlock::query()->where('block_id', $textBlock->id)->firstOrFail()->content)->toBe('Original text');
});

it('rejects mutations against published documents and cross-document targets, and locks Livewire identity properties', function (): void {
    bindCloseoutLivewireActor('editor-1');

    $published = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'lw-pub-target',
        'state' => DocumentState::Published->value,
    ]), 'editor-1');

    $pubSec = app(CreateSectionAction::class)($published, CreateSectionInput::fromValidated([
        'key' => 'pub-sec',
        'heading' => 'Published Section',
    ]), 'editor-1');

    $pubArt = app(CreateArticleAction::class)($pubSec, CreateArticleInput::fromValidated([
        'key' => 'pub-art',
        'layout' => 'default',
    ]), 'editor-1');

    $pubBlock = app(CreateBlockAction::class)($pubArt, CreateBlockInput::fromValidated([
        'type' => 'list',
        'slot' => 'default',
        'key' => 'pub-list',
        'payload' => ['title' => 'Published List', 'variant' => 'bullet'],
    ]), 'editor-1');

    $pubList = ListBlock::query()->where('block_id', $pubBlock->id)->firstOrFail();
    $pubItem = app(CreateListItemAction::class)($pubList, CreateListItemInput::fromValidated(['label' => 'Published Item']), 'editor-1');

    // Mutation services must reject published targets
    $contentSvc = app(ContentMutationService::class);
    $listSvc = app(ListItemMutationService::class);
    $structSvc = app(SectionArticleMutationService::class);
    $blockSvc = app(BlockStructureMutationService::class);

    expect(fn () => $structSvc->createSection($published->id, ['heading' => 'Illegal']))->toThrow(StateConflictException::class)
        ->and(fn () => $structSvc->updateSection($pubSec->id, ['heading' => 'Illegal']))->toThrow(StateConflictException::class)
        ->and(fn () => $structSvc->reorderSections($published->id, [$pubSec->id]))->toThrow(StateConflictException::class)
        ->and(fn () => $structSvc->deleteSection($pubSec->id))->toThrow(StateConflictException::class)
        ->and(fn () => $structSvc->createArticle($pubSec->id, ['layout' => 'default']))->toThrow(StateConflictException::class)
        ->and(fn () => $structSvc->updateArticle($pubArt->id, ['heading' => 'Illegal']))->toThrow(StateConflictException::class)
        ->and(fn () => $structSvc->deleteArticle($pubArt->id))->toThrow(StateConflictException::class)
        ->and(fn () => $blockSvc->createBlock($pubArt->id, 'text', 'default'))->toThrow(StateConflictException::class)
        ->and(fn () => $blockSvc->toggleBlockVisibility($pubBlock->id, false))->toThrow(StateConflictException::class)
        ->and(fn () => $blockSvc->deleteBlock($pubBlock->id))->toThrow(StateConflictException::class)
        ->and(fn () => $contentSvc->updateBlockPayload($pubBlock->id, ['title' => 'Illegal']))->toThrow(StateConflictException::class)
        ->and(fn () => $listSvc->createItem($pubBlock->id, ['label' => 'Illegal']))->toThrow(StateConflictException::class)
        ->and(fn () => $listSvc->updateItem($pubItem->id, ['label' => 'Illegal']))->toThrow(StateConflictException::class)
        ->and(fn () => $listSvc->deleteItem($pubItem->id))->toThrow(StateConflictException::class);

    // Cross-document isolation: Document A components cannot mutate Document B records
    $docA = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'lw-doc-a',
        'state' => DocumentState::Draft->value,
    ]), 'editor-1');

    $docB = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'lw-doc-b',
        'state' => DocumentState::Draft->value,
    ]), 'editor-1');

    $secB = app(CreateSectionAction::class)($docB, CreateSectionInput::fromValidated(['key' => 'b-sec', 'heading' => 'Doc B Sec']), 'editor-1');
    $artB = app(CreateArticleAction::class)($secB, CreateArticleInput::fromValidated(['key' => 'b-art', 'layout' => 'default']), 'editor-1');
    $blkB = app(CreateBlockAction::class)($artB, CreateBlockInput::fromValidated([
        'type' => 'text',
        'slot' => 'default',
        'key' => 'b-txt',
        'payload' => ['content' => 'Doc B Copy', 'format' => 'plain'],
    ]), 'editor-1');

    expect(fn () => $structSvc->updateSection($secB->id, ['heading' => 'Hijack'], $docA->id))->toThrow(ContentNotFoundException::class)
        ->and(fn () => $structSvc->updateArticle($artB->id, ['heading' => 'Hijack'], $docA->id))->toThrow(ContentNotFoundException::class)
        ->and(fn () => $contentSvc->updateBlockPayload($blkB->id, ['content' => 'Hijack'], $docA->id))->toThrow(ContentNotFoundException::class);

    Livewire::test(DocumentCanvas::class, ['documentId' => $docA->id])
        ->call('toggleSectionVisibility', $secB->id, false)
        ->assertSee('data-content-canvas-error', false);

    Livewire::test(StructuralInspectorDrawer::class, ['documentId' => $docA->id])
        ->call('openSection', $secB->id)
        ->assertSet('open', false);

    expect(Section::query()->whereKey($secB->id)->firstOrFail()->heading)->toBe('Doc B Sec')
        ->and(TextBlock::query()->where('block_id', $blkB->id)->firstOrFail()->content)->toBe('Doc B Copy');

    // #[Locked] property tampering fails cleanly
    expect(fn () => Livewire::test(DocumentCanvas::class, ['documentId' => $docA->id])->set('documentId', $docB->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
    expect(fn () => Livewire::test(InlineTextEditor::class, ['documentId' => $docA->id, 'blockId' => $blkB->id])->set('blockId', 999))
        ->toThrow(CannotUpdateLockedPropertyException::class);
    expect(fn () => Livewire::test(BlockLiveFrame::class, ['documentId' => $docA->id, 'blockId' => $blkB->id])->set('documentId', $docB->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
    expect(fn () => Livewire::test(BlockInspectorDrawer::class, ['documentId' => $docA->id])->set('documentId', $docB->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
    expect(fn () => Livewire::test(StructuralActionBar::class, ['documentId' => $docA->id, 'targetType' => 'section', 'targetId' => $secB->id])->set('targetId', 999))
        ->toThrow(CannotUpdateLockedPropertyException::class);
    expect(fn () => Livewire::test(StructuralInspectorDrawer::class, ['documentId' => $docA->id])->set('canChangeVariant', true))
        ->toThrow(CannotUpdateLockedPropertyException::class);
    expect(fn () => Livewire::test(DraftToolbar::class, ['documentableType' => 'page', 'documentableId' => 'lw-doc-a'])->set('documentableId', 'lw-doc-b'))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('handles concurrently deleted targets, forged payloads, unsafe URIs, and XSS vectors safely', function (): void {
    bindCloseoutLivewireActor('editor-1');

    $registry = app(BlueprintRegistry::class);
    $registry->register((new PhpBlueprintLoader(new Filesystem))->load(dirname(__DIR__, 3).'/Content/tests/Fixtures/Blueprints/fluxnrg_landing.php'));

    $draft = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'lw-boundary-1',
        'state' => DocumentState::Draft->value,
        'blueprint_key' => 'fluxnrg.landing',
    ]), 'editor-1');
    app(SyncDocumentBlueprintAction::class)($draft, SyncDocumentBlueprintInput::fromValidated(), 'editor-1');

    // Forged embed when content.embeds.enabled === false
    config(['content.embeds.enabled' => false]);
    $hero = $draft->sections()->where('key', 'hero')->firstOrFail();
    $heroArt = $hero->articles()->firstOrFail();

    expect(fn () => app(BlockStructureMutationService::class)->createBlock($heroArt->id, 'embed', 'default', 'youtube'))
        ->toThrow(CapabilityViolationException::class);

    // Concurrently deleted targets fail cleanly without 500s
    $freeform = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'lw-stale-1',
        'state' => DocumentState::Draft->value,
    ]), 'editor-1');
    $sec = app(CreateSectionAction::class)($freeform, CreateSectionInput::fromValidated([
        'key' => 'xss',
        'eyebrow' => '<script>alert("eyebrow")</script>',
        'heading' => '<img src=x onerror=alert(1)>',
        'subheading' => '<svg onload=alert(1)>',
    ]), 'editor-1');
    $art = app(CreateArticleAction::class)($sec, CreateArticleInput::fromValidated([
        'key' => 'xss-art',
        'layout' => 'default',
        'heading' => '<script>alert("art")</script>',
    ]), 'editor-1');
    $cta = app(CreateBlockAction::class)($art, CreateBlockInput::fromValidated([
        'type' => 'cta',
        'slot' => 'default',
        'key' => 'xss-cta',
        'payload' => ['label' => '<script>alert("cta")</script>', 'url' => '/safe'],
    ]), 'editor-1');
    $txt = app(CreateBlockAction::class)($art, CreateBlockInput::fromValidated([
        'type' => 'text',
        'slot' => 'default',
        'key' => 'xss-txt',
        'payload' => [
            'title' => '<script>alert("title")</script>',
            'content' => '<p onclick="alert(1)">Safe</p><script>alert(1)</script><a href="javascript:alert(1)">Bad</a>',
            'format' => TextFormat::Html->value,
        ],
    ]), 'editor-1');

    // Unsafe URL schemes rejected on write & stripped on render
    expect(fn () => app(ContentMutationService::class)->updateBlockPayload($cta->id, [
        'label' => 'Bad',
        'url' => 'javascript:alert(1)',
    ], $freeform->id))->toThrow(ValidationException::class);

    expect(ContentMarkup::safeUrl('javascript:alert(1)'))->toBeNull()
        ->and(ContentMarkup::safeUrl('data:text/html,<script>alert(1)</script>'))->toBeNull()
        ->and(ContentMarkup::safeUrl('vbscript:msgbox(1)'))->toBeNull()
        ->and(ContentMarkup::safeUrl('//evil.example/phish'))->toBeNull()
        ->and(ContentMarkup::safeUrl('https://example.com/ok'))->toBe('https://example.com/ok');

    // Public rendering escapes metadata & sanitizes HTML
    $view = app(GetDraftDocumentViewQuery::class)('page', 'lw-stale-1', 'editor-1');
    $rendered = Blade::render('<x-content::document :view="$view" :editable="false" />', ['view' => $view]);

    expect($rendered)
        ->not()->toContain('<script>')
        ->not()->toContain('<img src=x')
        ->not()->toContain('<svg')
        ->not()->toContain('onclick=')
        ->not()->toContain('javascript:')
        ->toContain('&lt;script&gt;alert(&quot;eyebrow&quot;)&lt;/script&gt;')
        ->toContain('&lt;img src=x onerror=alert(1)&gt;');

    // StructuralActionBar surfaces non-auth errors cleanly on article and slot bars
    $repDoc = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'lw-rep-err',
        'state' => DocumentState::Draft->value,
        'blueprint_key' => 'fluxnrg.landing',
    ]), 'editor-1');
    app(SyncDocumentBlueprintAction::class)($repDoc, SyncDocumentBlueprintInput::fromValidated(), 'editor-1');
    $pillars = $repDoc->sections()->where('key', 'pillars')->firstOrFail();
    $minArt = $pillars->articles()->firstOrFail();

    Livewire::test(StructuralActionBar::class, [
        'documentId' => $repDoc->id,
        'targetType' => 'article',
        'targetId' => $minArt->id,
    ])
        ->call('confirmDeleteTarget')
        ->assertSee('data-content-structural-error', false);

    // Unsafe URLs rejected on ImageBlock.link_url and ListItem.url
    $img = app(CreateBlockAction::class)($art, CreateBlockInput::fromValidated([
        'type' => 'image',
        'slot' => 'default',
        'key' => 'xss-img',
        'payload' => ['alt_text' => '<script>alert("alt")</script>', 'caption' => '<img src=x onerror=alert(1)>'],
    ]), 'editor-1');
    expect(fn () => app(ContentMutationService::class)->updateBlockPayload($img->id, [
        'alt_text' => 'Safe',
        'link_url' => 'vbscript:msgbox(1)',
    ], $freeform->id))->toThrow(ValidationException::class);

    $listBlk = app(CreateBlockAction::class)($art, CreateBlockInput::fromValidated([
        'type' => 'list',
        'slot' => 'default',
        'key' => 'xss-list',
        'payload' => ['title' => 'Safe List', 'variant' => 'bullet'],
    ]), 'editor-1');
    expect(fn () => app(ListItemMutationService::class)->createItem($listBlk->id, [
        'label' => 'Item',
        'url' => 'data:text/html,<script>alert(1)</script>',
    ], $freeform->id))->toThrow(ValidationException::class);

    // Stale/deleted block ID handled gracefully in Livewire components
    $txtId = $txt->id;
    $txt->delete();

    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $freeform->id])
        ->call('openBlock', $txtId, 'xss')
        ->assertSet('open', false);

    Livewire::test(DocumentCanvas::class, ['documentId' => $freeform->id])
        ->call('toggleBlockVisibility', $txtId, false)
        ->assertSee('data-content-canvas-error', false);
});
