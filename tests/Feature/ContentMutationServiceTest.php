<?php

declare(strict_types=1);

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Studeo\Content\Actions\CreateArticleAction;
use Studeo\Content\Actions\CreateBlockAction;
use Studeo\Content\Actions\CreateDocumentAction;
use Studeo\Content\Actions\CreateSectionAction;
use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\Contracts\ContentAuthorizationContext;
use Studeo\Content\Contracts\ContentAuthorizer;
use Studeo\Content\Contracts\ContentMediaResolver;
use Studeo\Content\Data\CreateArticleInput;
use Studeo\Content\Data\CreateBlockInput;
use Studeo\Content\Data\CreateDocumentInput;
use Studeo\Content\Data\CreateSectionInput;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Exceptions\InvalidHierarchyException;
use Studeo\Content\Models\Document;
use Studeo\Content\Services\NullContentMediaResolver;
use Studeo\ContentLivewire\Support\BlockStateReader;
use Studeo\ContentLivewire\Support\ContentMutationService;
use Studeo\ContentLivewire\Support\InspectorFormMapper;
use Studeo\ContentLivewire\Support\ListItemMutationService;

function bindLivewireTestActor(?string $actorId): void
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

it('executes draft lifecycle, block updates, list item nesting bounds, and fail-closed actor guards in mutation services', function (): void {
    bindLivewireTestActor(null);

    $mutations = app(ContentMutationService::class);

    expect(fn () => app(ContentMutationService::class)->startDraft('page', 'svc-1'))
        ->toThrow(AuthorizationException::class);

    bindLivewireTestActor('editor-1');
    $mutations = app(ContentMutationService::class);

    $published = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'svc-1',
        'state' => DocumentState::Published->value,
    ]), 'editor-1');

    $draft = $mutations->startDraft('page', 'svc-1');
    expect($draft->state)->toBe(DocumentState::Draft)
        ->and($draft->id)->not->toBe($published->id);

    $section = app(CreateSectionAction::class)($draft, CreateSectionInput::fromValidated([
        'key' => 'main',
        'heading' => 'Main',
    ]), 'editor-1');

    $article = app(CreateArticleAction::class)($section, CreateArticleInput::fromValidated([
        'key' => 'lead',
        'layout' => 'default',
    ]), 'editor-1');

    $listBlock = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'list',
        'slot' => 'default',
        'key' => 'items',
        'payload' => ['title' => 'List', 'variant' => 'bullet'],
    ]), 'editor-1');

    $listService = app(ListItemMutationService::class);
    $item1 = $listService->createItem($listBlock->id, ['label' => 'First', 'body' => null, 'url' => null, 'icon' => null]);
    $item2 = $listService->createItem($listBlock->id, ['label' => 'Second', 'body' => null, 'url' => null, 'icon' => null]);

    $listService->moveItem($listBlock->id, $item2->id, 'up');
    $reader = app(BlockStateReader::class);
    $blockData = $reader->findBlock($draft->id, $listBlock->id);
    expect($blockData?->list()?->items[0]->id)->toBe($item2->id);

    config(['content.lists.max_depth' => 1]);
    expect(fn () => $listService->indentItem($listBlock->id, $item1->id))
        ->toThrow(InvalidHierarchyException::class);

    config(['content.lists.max_depth' => 5]);
    $listService->indentItem($listBlock->id, $item1->id);
    $blockData = $reader->findBlock($draft->id, $listBlock->id);
    expect($blockData?->list()?->items[0]->children)->toHaveCount(1);

    $listService->outdentItem($listBlock->id, $item1->id);
    $blockData = $reader->findBlock($draft->id, $listBlock->id);
    expect($blockData?->list()?->items)->toHaveCount(2);

    // Media upload fallback size cap when preset has no declared requirements
    Storage::fake('public');
    config(['content-livewire.upload_max_kb' => 1]);
    $oversized = UploadedFile::fake()->image('big.png', 100, 100)->size(2048);

    expect(fn () => $mutations->uploadMedia($oversized, 'unknown-preset'))
        ->toThrow(ValidationException::class);

    // Focal coordinate clamping in InspectorFormMapper
    expect(InspectorFormMapper::clampCoordinate(150.5))->toBe('100')
        ->and(InspectorFormMapper::clampCoordinate(-10))->toBe('0');

    // Promote and discard
    $mutations->promoteDraft('page', 'svc-1');
    expect(Document::query()->forDocumentable('page', 'svc-1')->draft()->exists())->toBeFalse();

    $mutations->startDraft('page', 'svc-1');
    $mutations->discardDraft('page', 'svc-1');
    expect(Document::query()->forDocumentable('page', 'svc-1')->draft()->exists())->toBeFalse();

    app()->bind(ContentAuthorizer::class, fn (): ContentAuthorizer => new class implements ContentAuthorizer
    {
        public function allows(ContentAuthorizationContext $context): bool
        {
            return false;
        }
    });

    expect(fn () => app(ContentMutationService::class)->startDraft('page', 'svc-1'))
        ->toThrow(AuthorizationException::class);
});

it('aligns server-side media upload size limits with active preset requirements and falls back to upload_max_kb', function (): void {
    Storage::fake('public');
    bindLivewireTestActor('editor-1');

    $mutations = app(ContentMutationService::class);

    // Custom tiny preset (2 KB) rejects a 10 KB upload even when flat upload_max_kb is 10240
    config(['content-livewire.upload_max_kb' => 10240]);
    config(['images.presets.tiny' => [
        'ratio' => null,
        'widths' => [64],
        'quality' => 80,
        'max_bytes' => 2048,
    ]]);
    $tooLargeForTiny = UploadedFile::fake()->image('tiny.png', 64, 64)->size(10);

    expect(fn () => $mutations->uploadMedia($tooLargeForTiny, 'tiny'))
        ->toThrow(ValidationException::class);

    // Larger preset (banner = 20 MB) is not undercut by a smaller flat upload_max_kb (1 KB)
    config(['content-livewire.upload_max_kb' => 1]);
    $withinBannerLimit = UploadedFile::fake()->image('wide.png', 120, 40)->size(5);
    $stored = $mutations->uploadMedia($withinBannerLimit, 'banner');
    expect($stored->preset)->toBe('banner')
        ->and($stored->mediaRef)->not->toBe('');

    // When resolver returns null requirements, uploadMedia falls back to upload_max_kb
    app()->bind(ContentMediaResolver::class, NullContentMediaResolver::class);
    $mutationsWithNullResolver = app(ContentMutationService::class);
    $exceedsFallback = UploadedFile::fake()->image('fallback.png', 64, 64)->size(2048);

    expect(fn () => $mutationsWithNullResolver->uploadMedia($exceedsFallback, 'banner'))
        ->toThrow(ValidationException::class);
});
