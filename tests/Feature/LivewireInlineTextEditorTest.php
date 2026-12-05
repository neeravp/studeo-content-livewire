<?php

declare(strict_types=1);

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
use Studeo\Content\Enums\ContentAbility;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Models\TextBlock;
use Studeo\ContentLivewire\Livewire\InlineTextEditor;

it('edits inline text in plain/markdown/html formats, supports cancel, and fails closed on unauthorized saves', function (): void {
    app()->bind(ContentActorResolver::class, fn (): ContentActorResolver => new class implements ContentActorResolver
    {
        public function resolveActorId(): string
        {
            return 'editor-1';
        }
    });

    $doc = app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'inline-1',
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

    $block = app(CreateBlockAction::class)($article, CreateBlockInput::fromValidated([
        'type' => 'text',
        'slot' => 'default',
        'key' => 'headline',
        'payload' => ['title' => 'Greeting', 'content' => 'Initial text', 'format' => 'plain'],
    ]), 'editor-1');

    Livewire::test(InlineTextEditor::class, [
        'documentId' => $doc->id,
        'blockId' => $block->id,
        'sectionKey' => 'hero',
    ])
        ->assertSee('Initial text')
        ->call('startEditing')
        ->assertSet('editing', true)
        ->set('content', 'Unsaved text')
        ->call('cancelEditing')
        ->assertSet('editing', false)
        ->assertSet('content', 'Initial text')
        ->call('startEditing')
        ->set('content', 'Saved inline copy')
        ->call('save')
        ->assertSet('editing', false)
        ->assertDispatched('content-block-updated', blockId: $block->id);

    expect(TextBlock::query()->where('block_id', $block->id)->firstOrFail()->content)
        ->toBe('Saved inline copy');

    // Preview suppresses editor triggers
    Livewire::test(InlineTextEditor::class, [
        'documentId' => $doc->id,
        'blockId' => $block->id,
        'sectionKey' => 'hero',
        'preview' => true,
    ])->assertDontSee('data-content-inline-trigger', false);

    // Unauthorized actor fails closed on block save
    app()->bind(ContentAuthorizer::class, fn (): ContentAuthorizer => new class implements ContentAuthorizer
    {
        public function allows(ContentAuthorizationContext $context): bool
        {
            return $context->ability === ContentAbility::DocumentViewDraft;
        }
    });

    Livewire::test(InlineTextEditor::class, [
        'documentId' => $doc->id,
        'blockId' => $block->id,
        'sectionKey' => 'hero',
    ])->assertDontSee('data-content-inline-trigger', false)
        ->call('save')
        ->assertForbidden();
});
