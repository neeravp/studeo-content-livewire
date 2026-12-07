<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Studeo\Content\Actions\CreateArticleAction;
use Studeo\Content\Actions\CreateBlockAction;
use Studeo\Content\Actions\CreateDocumentAction;
use Studeo\Content\Actions\CreateSectionAction;
use Studeo\Content\Contracts\BlockTypeDefinition;
use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\Contracts\ContentMediaResolver;
use Studeo\Content\Contracts\EmbedResolver;
use Studeo\Content\Data\CreateArticleInput;
use Studeo\Content\Data\CreateBlockInput;
use Studeo\Content\Data\CreateDocumentInput;
use Studeo\Content\Data\CreateSectionInput;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Exceptions\InvalidEmbedException;
use Studeo\Content\Models\CtaBlock;
use Studeo\Content\Models\ImageBlock;
use Studeo\Content\Models\TextBlock;
use Studeo\Content\Services\BlockTypeRegistry;
use Studeo\Content\Services\NullContentMediaResolver;
use Studeo\ContentLivewire\Livewire\BlockInspectorDrawer;
use Studeo\ContentLivewire\Livewire\BlockLiveFrame;
use Studeo\ContentLivewire\Support\BlockRendererRegistry;

it('inspects and updates text, image upload with focal picker, list items, cta, embed errors, and custom block editor views', function (): void {
    Storage::fake('public');

    app()->bind(ContentActorResolver::class, fn (): ContentActorResolver => new class implements ContentActorResolver
    {
        public function resolveActorId(): string
        {
            return 'editor-1';
        }
    });

    $doc = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'inspector-1',
        'state' => DocumentState::Draft->value,
    ]), 'editor-1');

    $section = app(CreateSectionAction::class)($doc, CreateSectionInput::fromValidated([
        'key' => 'main',
        'heading' => 'Main',
    ]), 'editor-1');

    $article = app(CreateArticleAction::class)($section, CreateArticleInput::fromValidated([
        'key' => 'lead',
        'layout' => 'default',
    ]), 'editor-1');

    $textBlock = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'text',
        'slot' => 'default',
        'key' => 'copy',
        'payload' => ['title' => 'Old', 'content' => 'Hello', 'format' => 'plain'],
    ]), 'editor-1');

    $imageBlock = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'image',
        'slot' => 'default',
        'key' => 'visual',
        'payload' => ['alt_text' => '', 'lightbox' => false],
    ]), 'editor-1');

    $listBlock = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'list',
        'slot' => 'default',
        'key' => 'steps',
        'payload' => ['title' => 'Steps', 'variant' => 'bullet'],
    ]), 'editor-1');

    $ctaBlock = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'cta',
        'slot' => 'default',
        'key' => 'action',
        'payload' => ['label' => 'Go', 'url' => '/go'],
    ]), 'editor-1');

    // BlockLiveFrame renders edit trigger and refreshes on event
    Livewire::test(BlockLiveFrame::class, [
        'documentId' => $doc->id,
        'blockId' => $imageBlock->id,
        'sectionKey' => 'main',
    ])
        ->assertSee('data-content-image-placeholder', false)
        ->assertSee('data-content-inspect-trigger', false);

    // Text full mode
    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
        ->call('openBlock', $textBlock->id, 'main')
        ->assertSet('open', true)
        ->assertSet('blockType', 'text')
        ->set('form.title', 'Full Title')
        ->set('form.format', 'markdown')
        ->set('form.content', '**Markdown body**')
        ->call('saveBlock')
        ->assertSet('open', false)
        ->assertDispatched('content-block-updated', blockId: $textBlock->id);

    $updatedText = TextBlock::query()->where('block_id', $textBlock->id)->firstOrFail();
    expect($updatedText->title)->toBe('Full Title')
        ->and($updatedText->format->value)->toBe('markdown');

    // Image upload + focal coordinates
    $upload = UploadedFile::fake()->image('banner.png', 64, 64);

    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
        ->call('openBlock', $imageBlock->id, 'main')
        ->set('mediaUpload', $upload)
        ->set('form.focal_x', '25.5')
        ->set('form.focal_y', '75.25')
        ->set('form.alt_text', 'Uploaded banner')
        ->set('form.lightbox', true)
        ->call('saveBlock')
        ->assertSet('open', false);

    $updatedImage = ImageBlock::query()->where('block_id', $imageBlock->id)->firstOrFail();
    expect($updatedImage->media_ref)->not->toBeNull()
        ->and($updatedImage->focal_x)->toBe(25.5)
        ->and($updatedImage->focal_y)->toBe(75.25)
        ->and($updatedImage->alt_text)->toBe('Uploaded banner')
        ->and($updatedImage->lightbox)->toBeTrue();

    // List item CRUD + indent/outdent + reorder
    $listDrawer = Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
        ->call('openBlock', $listBlock->id, 'main')
        ->set('newListItem.label', 'Alpha')
        ->call('addListItem')
        ->set('newListItem.label', 'Beta')
        ->call('addListItem');

    /** @var list<array{id: int, label: string}> $items */
    $items = $listDrawer->get('listItems');
    expect($items)->toHaveCount(2);

    $listDrawer->call('mutateListItem', 'indent', $items[1]['id']);
    /** @var list<array{id: int, depth: int}> $nested */
    $nested = $listDrawer->get('listItems');
    expect($nested[1]['depth'])->toBe(1);

    // CTA safe URL guard & update
    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
        ->call('openBlock', $ctaBlock->id, 'main')
        ->set('form.label', 'Bad Link')
        ->set('form.url', 'javascript:alert(1)')
        ->call('saveBlock')
        ->assertSet('open', true)
        ->assertHasNoErrors();

    expect(CtaBlock::query()->where('block_id', $ctaBlock->id)->firstOrFail()->url)->toBe('/go');

    // Embed InvalidEmbedException surfacing cleanly
    config(['content.embeds.enabled' => true]);
    app()->bind(EmbedResolver::class, fn (): EmbedResolver => new class implements EmbedResolver
    {
        public function validate(string $provider, ?string $reference = null, array $params = []): array
        {
            if ($provider !== 'youtube') {
                throw InvalidEmbedException::disallowedProvider($provider);
            }

            return $params;
        }

        public function resolve(string $provider, ?string $reference = null, array $params = []): array
        {
            return [];
        }
    });
    app()->forgetInstance(BlockTypeRegistry::class);

    $embedBlock = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'embed',
        'slot' => 'default',
        'key' => 'video',
        'payload' => ['provider' => 'youtube', 'reference' => '123', 'params' => []],
    ]), 'editor-1');

    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
        ->call('openBlock', $embedBlock->id, 'main')
        ->set('form.provider', 'disallowed')
        ->call('saveBlock')
        ->assertSet('open', true)
        ->assertSee('not allowlisted');

    // Custom block editor hook
    $customDir = sys_get_temp_dir().'/clw-custom-ed-'.uniqid();
    mkdir($customDir, 0777, true);
    file_put_contents($customDir.'/badge-ed.blade.php', '<div data-custom-livewire-editor>Custom Editor Hook</div>');
    view()->addLocation($customDir);

    try {
        app(BlockTypeRegistry::class)->register(
            new class implements BlockTypeDefinition
            {
                public function type(): string
                {
                    return 'badge_widget';
                }

                public function modelClass(): string
                {
                    return TextBlock::class;
                }

                public function defaultPayload(): array
                {
                    return ['code' => 'A'];
                }

                public function validatePayload(array $payload): array
                {
                    return $payload;
                }

                public function persist(int $blockId, array $payload): Model
                {
                    return new TextBlock;
                }

                public function hydrateBatch(array $blockIds): array
                {
                    return [];
                }

                public function serialize(Model $typedBlock): array
                {
                    return [];
                }

                public function cloneToBlock(Model $sourceTypedBlock, int $targetBlockId): Model
                {
                    return new TextBlock;
                }
            },
        );
        app(BlockRendererRegistry::class)->register('badge_widget', 'badge-ed', 'badge-ed');

        $customBlock = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
            'type' => 'badge_widget',
            'slot' => 'default',
            'key' => 'widget',
        ]), 'editor-1');

        Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
            ->call('openBlock', $customBlock->id, 'main')
            ->assertSee('Custom Editor Hook');
    } finally {
        @unlink($customDir.'/badge-ed.blade.php');
        @rmdir($customDir);
    }
});

it('surfaces Livewire upload errors, per-preset constraints, and staged-upload feedback in the image inspector', function (): void {
    Storage::fake('public');

    app()->bind(ContentActorResolver::class, fn (): ContentActorResolver => new class implements ContentActorResolver
    {
        public function resolveActorId(): string
        {
            return 'editor-1';
        }
    });

    $doc = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'inspector-upload-1',
        'state' => DocumentState::Draft->value,
    ]), 'editor-1');

    $section = app(CreateSectionAction::class)($doc, CreateSectionInput::fromValidated([
        'key' => 'main',
        'heading' => 'Main',
    ]), 'editor-1');

    $article = app(CreateArticleAction::class)($section, CreateArticleInput::fromValidated([
        'key' => 'lead',
        'layout' => 'default',
    ]), 'editor-1');

    $defaultImage = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'image',
        'slot' => 'default',
        'key' => 'default_visual',
        'payload' => ['alt_text' => 'Default visual'],
    ]), 'editor-1');

    $bannerImage = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'image',
        'slot' => 'default',
        'key' => 'banner_visual',
        'payload' => ['alt_text' => 'Banner visual', 'media_preset' => 'banner'],
    ]), 'editor-1');

    config(['images.presets.tight' => [
        'ratio' => null,
        'widths' => [64],
        'quality' => 80,
        'max_bytes' => 512000,
        'accept' => ['png', 'webp'],
    ]]);

    $tightImage = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'image',
        'slot' => 'default',
        'key' => 'tight_visual',
        'payload' => ['alt_text' => 'Tight visual', 'media_preset' => 'tight'],
    ]), 'editor-1');

    // Default preset (image) passes 10 MB and normalized MIME accept list
    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
        ->call('openBlock', $defaultImage->id, 'main')
        ->assertSee('data-max-size="10485760"', false)
        ->assertSee('data-accept="image/jpeg,image/png,image/webp,image/gif"', false);

    // Explicit banner preset passes 20 MB
    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
        ->call('openBlock', $bannerImage->id, 'main')
        ->assertSee('data-max-size="20971520"', false);

    // Custom preset passes 512000 bytes and image/png,image/webp
    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
        ->call('openBlock', $tightImage->id, 'main')
        ->assertSee('data-max-size="512000"', false)
        ->assertSee('data-accept="image/png,image/webp"', false);

    // Null requirements fall back to config upload_max_kb * 1024 and image/*
    config(['content-livewire.upload_max_kb' => 2048]);
    $originalResolver = app(ContentMediaResolver::class);
    app()->bind(ContentMediaResolver::class, NullContentMediaResolver::class);

    try {
        Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
            ->call('openBlock', $defaultImage->id, 'main')
            ->assertSee('data-max-size="2097152"', false)
            ->assertSee('data-accept="image/*"', false);
    } finally {
        app()->instance(ContentMediaResolver::class, $originalResolver);
        config(['content-livewire.upload_max_kb' => 10240]);
    }

    // Livewire _uploadErrored JSON validation error surfaces inside <x-studeo::file-input>
    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
        ->call('openBlock', $defaultImage->id, 'main')
        ->call(
            '_uploadErrored',
            'mediaUpload',
            json_encode(['errors' => ['files.0' => ['The upload exceeds the server limit.']]], JSON_THROW_ON_ERROR),
            false,
        )
        ->assertHasErrors('mediaUpload')
        ->assertSee('data-studeo-invalid', false)
        ->assertSee('data-studeo-file-input-error', false)
        ->assertSee('The upload exceeds the server limit.')
        ->assertDontSee('data-content-image-upload-staged', false);

    // Livewire _uploadErrored with null (HTTP 413 / PHP upload limit) surfaces fallback error
    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
        ->call('openBlock', $defaultImage->id, 'main')
        ->call('_uploadErrored', 'mediaUpload', null, false)
        ->assertHasErrors('mediaUpload')
        ->assertSee('data-studeo-file-input-error', false)
        ->assertSee('failed to upload');

    // Server-side ValidationException during updatedMediaUpload surfaces on mediaUpload
    $oversizedForTight = UploadedFile::fake()->image('too-big.png', 64, 64)->size(600);
    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
        ->call('openBlock', $tightImage->id, 'main')
        ->set('mediaUpload', $oversizedForTight)
        ->assertHasErrors('mediaUpload')
        ->assertSet('mediaUpload', null)
        ->assertSee('data-studeo-file-input-error', false)
        ->assertDontSee('data-content-image-upload-staged', false);

    // Server-side ContentMediaException::rejected surfaces on mediaUpload
    $notAnImage = UploadedFile::fake()->create('notes.txt', 10, 'text/plain');
    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
        ->call('openBlock', $tightImage->id, 'main')
        ->set('mediaUpload', $notAnImage)
        ->assertHasErrors('mediaUpload')
        ->assertSet('mediaUpload', null)
        ->assertSee('data-studeo-file-input-error', false)
        ->assertDontSee('data-content-image-upload-staged', false);

    // Valid upload clears errors, updates preview_url, resets mediaUpload, shows staged feedback, and saves
    $validUpload = UploadedFile::fake()->image('hero-shot.png', 64, 64);
    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
        ->call('openBlock', $defaultImage->id, 'main')
        ->call('_uploadErrored', 'mediaUpload', null, false)
        ->assertHasErrors('mediaUpload')
        ->set('mediaUpload', $validUpload)
        ->assertHasNoErrors('mediaUpload')
        ->assertSet('mediaUpload', null)
        ->assertDontSee('data-studeo-file-input-error', false)
        ->assertSee('data-content-image-upload-staged', false)
        ->assertSee('hero-shot.png uploaded. Click Save changes to apply it to this block.')
        ->call('saveBlock')
        ->assertSet('open', false);

    $savedImage = ImageBlock::query()->where('block_id', $defaultImage->id)->firstOrFail();
    expect($savedImage->media_ref)->not->toBeNull();
});

it('renders a header Save shortcut alongside the footer Save changes button only for editable block types', function (): void {
    app()->bind(ContentActorResolver::class, fn (): ContentActorResolver => new class implements ContentActorResolver
    {
        public function resolveActorId(): string
        {
            return 'editor-1';
        }
    });

    $doc = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'inspector-header-save-1',
        'state' => DocumentState::Draft->value,
    ]), 'editor-1');

    $section = app(CreateSectionAction::class)($doc, CreateSectionInput::fromValidated([
        'key' => 'main',
        'heading' => 'Main',
    ]), 'editor-1');

    $article = app(CreateArticleAction::class)($section, CreateArticleInput::fromValidated([
        'key' => 'lead',
        'layout' => 'default',
    ]), 'editor-1');

    $imageBlock = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'image',
        'slot' => 'default',
        'key' => 'visual',
        'payload' => ['alt_text' => 'Initial alt'],
    ]), 'editor-1');

    app(BlockTypeRegistry::class)->register(
        new class implements BlockTypeDefinition
        {
            public function type(): string
            {
                return 'readonly_widget';
            }

            public function modelClass(): string
            {
                return TextBlock::class;
            }

            public function defaultPayload(): array
            {
                return ['code' => 'R'];
            }

            public function validatePayload(array $payload): array
            {
                return $payload;
            }

            public function persist(int $blockId, array $payload): Model
            {
                return new TextBlock;
            }

            public function hydrateBatch(array $blockIds): array
            {
                return [];
            }

            public function serialize(Model $typedBlock): array
            {
                return [];
            }

            public function cloneToBlock(Model $sourceTypedBlock, int $targetBlockId): Model
            {
                return new TextBlock;
            }
        },
    );

    $readonlyBlock = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'readonly_widget',
        'slot' => 'default',
        'key' => 'readonly',
    ]), 'editor-1');

    $editableDrawer = Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
        ->call('openBlock', $imageBlock->id, 'main');

    $dom = new DOMDocument;
    @$dom->loadHTML($editableDrawer->html(true));
    $xpath = new DOMXPath($dom);
    $headerButtons = $xpath->query('//*[@data-content-inspector-header-save]');
    $footerButtons = $xpath->query('//*[@data-content-inspector-save]');

    assert($headerButtons instanceof DOMNodeList);
    assert($footerButtons instanceof DOMNodeList);

    $headerButton = $headerButtons->item(0);
    $footerButton = $footerButtons->item(0);

    assert($headerButton instanceof DOMElement);
    assert($footerButton instanceof DOMElement);

    expect($headerButtons->length)->toBe(1)
        ->and(trim($headerButton->textContent))->toBe('Save')
        ->and($headerButton->getAttribute('wire:click'))->toBe('saveBlock')
        ->and($footerButtons->length)->toBe(1)
        ->and(trim($footerButton->textContent))->toBe('Save changes');

    $editableDrawer
        ->assertSee('data-content-inspector-header-save', false)
        ->assertSee('data-content-inspector-save', false)
        ->assertSee('Save changes')
        ->set('form.alt_text', 'Saved from header')
        ->call('saveBlock')
        ->assertSet('open', false);

    expect(ImageBlock::query()->where('block_id', $imageBlock->id)->firstOrFail()->alt_text)
        ->toBe('Saved from header');

    Livewire::test(BlockInspectorDrawer::class, ['documentId' => $doc->id])
        ->call('openBlock', $readonlyBlock->id, 'main')
        ->assertDontSee('data-content-inspector-header-save', false)
        ->assertDontSee('data-content-inspector-save', false);
});
