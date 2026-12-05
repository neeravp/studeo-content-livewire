<?php

declare(strict_types=1);

use Livewire\Livewire;
use Studeo\Content\Actions\CreateDocumentAction;
use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\Contracts\ContentAuthorizationContext;
use Studeo\Content\Contracts\ContentAuthorizer;
use Studeo\Content\Data\CreateDocumentInput;
use Studeo\Content\Enums\ContentAbility;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Models\Document;
use Studeo\ContentLivewire\Livewire\DraftToolbar;

it('manages draft start, preview toggle, publish, and discard with fail-closed authorizer checks', function (): void {
    app()->bind(ContentActorResolver::class, fn (): ContentActorResolver => new class implements ContentActorResolver
    {
        public function resolveActorId(): string
        {
            return 'editor-1';
        }
    });

    app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'toolbar-1',
        'state' => DocumentState::Published->value,
    ]), 'editor-1');

    Livewire::test(DraftToolbar::class, [
        'documentableType' => 'page',
        'documentableId' => 'toolbar-1',
        'blueprintKey' => null,
        'hasDraft' => false,
        'hasPublished' => true,
        'version' => 1,
        'preview' => false,
    ])
        ->assertSee('Published')
        ->assertSee('Start Draft')
        ->call('startDraft')
        ->assertSet('hasDraft', true)
        ->assertSee('Draft')
        ->assertDispatched('content-draft-changed')
        ->call('togglePreview')
        ->assertSet('preview', true)
        ->assertDispatched('content-preview-toggled')
        ->call('togglePreview')
        ->call('openConfirm', 'publish')
        ->assertSet('confirmMode', 'publish')
        ->call('confirmAction')
        ->assertSet('hasDraft', false)
        ->assertSet('confirmMode', null);

    expect(Document::query()->forDocumentable('page', 'toolbar-1')->draft()->exists())->toBeFalse();

    // Start draft again then discard
    Livewire::test(DraftToolbar::class, [
        'documentableType' => 'page',
        'documentableId' => 'toolbar-1',
        'blueprintKey' => null,
        'hasDraft' => false,
        'hasPublished' => true,
        'version' => 2,
        'preview' => false,
    ])
        ->call('startDraft')
        ->assertSet('hasDraft', true)
        ->call('openConfirm', 'discard')
        ->call('confirmAction')
        ->assertSet('hasDraft', false);

    // Unauthorized actor cannot publish
    app()->bind(ContentAuthorizer::class, fn (): ContentAuthorizer => new class implements ContentAuthorizer
    {
        public function allows(ContentAuthorizationContext $context): bool
        {
            return $context->ability !== ContentAbility::DocumentPublish;
        }
    });

    Livewire::test(DraftToolbar::class, [
        'documentableType' => 'page',
        'documentableId' => 'toolbar-1',
        'blueprintKey' => null,
        'hasDraft' => true,
        'hasPublished' => true,
        'version' => 2,
        'preview' => false,
    ])->assertDontSee('data-content-publish-trigger', false);
});

it('renders the draft toolbar root with data-studeo-scope and studeo-content-editor-bar matching the package stylesheet selector', function (): void {
    app()->bind(ContentActorResolver::class, fn (): ContentActorResolver => new class implements ContentActorResolver
    {
        public function resolveActorId(): string
        {
            return 'editor-1';
        }
    });

    app(CreateDocumentAction::class)(CreateDocumentInput::fromValidated([
        'documentable_type' => 'page',
        'documentable_id' => 'toolbar-selector-1',
        'state' => DocumentState::Published->value,
    ]), 'editor-1');

    $component = Livewire::test(DraftToolbar::class, [
        'documentableType' => 'page',
        'documentableId' => 'toolbar-selector-1',
        'blueprintKey' => null,
        'hasDraft' => false,
        'hasPublished' => true,
        'version' => 1,
        'preview' => false,
    ]);

    $css = (string) file_get_contents(dirname(__DIR__, 2).'/resources/css/content-livewire.css');

    expect($component->html())
        ->toMatch('/<div\b[^>]*\bdata-studeo-scope\b[^>]*class="[^"]*\bstudeo-content-editor-bar\b/s')
        ->and($css)->toContain('[data-studeo-scope].studeo-content-editor-bar')
        ->and($css)->not->toContain('[data-studeo-scope] .studeo-content-editor-bar');
});
