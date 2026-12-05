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
