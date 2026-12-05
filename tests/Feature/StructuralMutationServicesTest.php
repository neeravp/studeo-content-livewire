<?php

declare(strict_types=1);

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Filesystem\Filesystem;
use Studeo\Content\Actions\CreateDocumentAction;
use Studeo\Content\Actions\CreateSectionAction;
use Studeo\Content\Actions\SyncDocumentBlueprintAction;
use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\Contracts\ContentAuthorizationContext;
use Studeo\Content\Contracts\ContentAuthorizer;
use Studeo\Content\Data\CreateDocumentInput;
use Studeo\Content\Data\CreateSectionInput;
use Studeo\Content\Data\SyncDocumentBlueprintInput;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Exceptions\CapabilityViolationException;
use Studeo\Content\Services\BlueprintRegistry;
use Studeo\Content\Services\PhpBlueprintLoader;
use Studeo\ContentLivewire\Support\BlockStructureMutationService;
use Studeo\ContentLivewire\Support\SectionArticleMutationService;

function bindLivewireStructuralActor(?string $actorId): void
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

it('fails closed when actor is missing or unauthorized for structural mutations', function (): void {
    bindLivewireStructuralActor(null);

    $doc = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'struct-auth-1',
        'state' => DocumentState::Draft->value,
    ]), 'editor-1');

    expect(fn () => app(SectionArticleMutationService::class)->createSection($doc->id, ['heading' => 'Blocked']))
        ->toThrow(AuthorizationException::class);

    bindLivewireStructuralActor('reader-1');
    app()->bind(ContentAuthorizer::class, fn (): ContentAuthorizer => new class implements ContentAuthorizer
    {
        public function allows(ContentAuthorizationContext $context): bool
        {
            return false;
        }
    });

    expect(fn () => app(SectionArticleMutationService::class)->createSection($doc->id, ['heading' => 'Denied']))
        ->toThrow(AuthorizationException::class);
});

it('enforces repeatable min and max article bounds and allowed block types via structural mutation services', function (): void {
    bindLivewireStructuralActor('editor-1');

    $registry = app(BlueprintRegistry::class);
    $registry->register((new PhpBlueprintLoader(new Filesystem))->load(dirname(__DIR__, 3).'/Content/tests/Fixtures/Blueprints/fluxnrg_landing.php'));

    $doc = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'struct-bp-1',
        'state' => DocumentState::Draft->value,
        'blueprint_key' => 'fluxnrg.landing',
    ]), 'editor-1');

    app(SyncDocumentBlueprintAction::class)($doc, SyncDocumentBlueprintInput::fromValidated(), 'editor-1');

    $pillars = $doc->sections()->where('key', 'pillars')->firstOrFail();
    $sectionService = app(SectionArticleMutationService::class);
    $blockService = app(BlockStructureMutationService::class);

    // fluxnrg.landing pillars has min=1, max=4, starting with 1 stamped article
    expect($pillars->articles()->count())->toBe(1);

    // Deleting below min=1 throws CapabilityViolationException
    $firstArticle = $pillars->articles()->firstOrFail();
    expect(fn () => $sectionService->deleteArticle($firstArticle->id))
        ->toThrow(CapabilityViolationException::class);

    // Stamp up to max=4
    $sectionService->stampRepeatableArticle($pillars->id, ['heading' => 'Pillar 2']);
    $sectionService->stampRepeatableArticle($pillars->id, ['heading' => 'Pillar 3']);
    $sectionService->stampRepeatableArticle($pillars->id, ['heading' => 'Pillar 4']);

    expect($pillars->articles()->count())->toBe(4);
    expect(fn () => $sectionService->stampRepeatableArticle($pillars->id, ['heading' => 'Pillar 5']))
        ->toThrow(CapabilityViolationException::class);

    // Freeform CRUD and allowedBlockTypes filtering
    $freeform = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'struct-ff-1',
        'state' => DocumentState::Draft->value,
    ]), 'editor-1');

    $sec = $sectionService->createSection($freeform->id, ['heading' => 'Freeform Sec']);
    $art = $sectionService->createArticle($sec->id, ['heading' => 'Freeform Art', 'layout' => 'default']);

    expect($blockService->allowedBlockTypesForSection(null, null))->not->toContain('embed')
        ->and($blockService->allowedBlockTypesForSection(null, null))->toContain('text', 'list', 'image', 'cta');

    $block = $blockService->createBlock($art->id, 'text', 'default');
    $blockService->toggleBlockVisibility($block->id, false);
    expect($block->fresh()?->is_visible)->toBeFalse();

    $block2 = $blockService->createBlock($art->id, 'cta', 'default');
    $blockService->reorderBlocks($art->id, 'default', [$block2->id, $block->id]);
    expect($art->blocks()->orderBy('position')->pluck('id')->all())->toBe([$block2->id, $block->id]);

    $blockService->deleteBlock($block2->id);
    expect($art->blocks()->count())->toBe(1);

    // Ensure CreateSectionAction directly also works with section update/reorder/delete
    $sec2 = app(CreateSectionAction::class)($freeform, CreateSectionInput::fromValidated(['heading' => 'Sec Two']), 'editor-1');
    $sectionService->updateSection($sec->id, ['eyebrow' => 'Intro', 'heading' => 'Updated Sec', 'is_visible' => false]);
    $sectionService->reorderSections($freeform->id, [$sec2->id, $sec->id]);
    expect($freeform->sections()->orderBy('position')->pluck('id')->all())->toBe([$sec2->id, $sec->id]);
    $sectionService->deleteSection($sec2->id);
    expect($freeform->sections()->count())->toBe(1);
});
