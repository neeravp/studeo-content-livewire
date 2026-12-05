<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\DocumentView;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Queries\GetDraftDocumentViewQuery;
use Studeo\Content\Queries\GetPublishedDocumentViewQuery;
use Studeo\ContentLivewire\Support\ContentRenderContext;
use Studeo\ContentLivewire\Support\SectionPolicyResolver;

/**
 * Root dual-mode Document component that establishes request-scoped ContentRenderContext before slot evaluation.
 */
final class Document extends Component
{
    public ?DocumentView $documentView = null;

    public bool $pushed = false;

    public string $componentPrefix = 'content';

    public bool $canEdit = false;

    public bool $isDraft = false;

    public bool $hasDraft = false;

    public bool $hasPublished = false;

    public bool $hideEmptyArticleControls = false;

    public bool $hideEmptySectionControls = false;

    public function __construct(
        public readonly ContentRenderContext $contentContext,
        SectionPolicyResolver $policyResolver,
        ContentActorResolver $actorResolver,
        GetDraftDocumentViewQuery $draftQuery,
        GetPublishedDocumentViewQuery $publishedQuery,
        ?DocumentView $view = null,
        public bool $editable = false,
        public bool $preview = false,
        ?bool $hideEmptyArticleControls = null,
        ?bool $hideEmptySectionControls = null,
    ) {
        $this->documentView = $view;
        $this->componentPrefix = $contentContext->componentPrefix();
        $this->hideEmptyArticleControls = $hideEmptyArticleControls
            ?? (bool) config('content-livewire.editor.hide_empty_article_controls', false);
        $this->hideEmptySectionControls = $hideEmptySectionControls
            ?? (bool) config('content-livewire.editor.hide_empty_section_controls', false);

        if ($view === null) {
            return;
        }

        $actorId = $actorResolver->resolveActorId();
        $this->canEdit = $editable && $policyResolver->canEdit($actorId, $view->document());
        $this->isDraft = $view->document()->state === DocumentState::Draft;
        $this->resolveDraftFlags($draftQuery, $publishedQuery, $view, $actorId);
        $this->pushContextFrame($policyResolver, $view, $actorId);
    }

    public function render(): View
    {
        /** @var view-string $viewName */
        $viewName = 'content-livewire::components.document';

        return view($viewName);
    }

    private function resolveDraftFlags(
        GetDraftDocumentViewQuery $draftQuery,
        GetPublishedDocumentViewQuery $publishedQuery,
        DocumentView $view,
        ?string $actorId,
    ): void {
        $doc = $view->document();
        $this->hasDraft = $doc->state === DocumentState::Draft;
        $this->hasPublished = $doc->state === DocumentState::Published;

        if (! $this->canEdit || $actorId === null || $actorId === '') {
            return;
        }

        $this->hasDraft = $this->hasDraft || $draftQuery($doc->documentableType, $doc->documentableId, $actorId) !== null;
        $this->hasPublished = $this->hasPublished || $publishedQuery($doc->documentableType, $doc->documentableId) !== null;
    }

    private function pushContextFrame(SectionPolicyResolver $policyResolver, DocumentView $view, ?string $actorId): void
    {
        $isEditableDraft = $this->canEdit && $this->isDraft;

        $this->contentContext->pushDocument(
            view: $view,
            editable: $isEditableDraft,
            preview: $this->preview,
            actorId: $actorId,
            sectionPolicies: $isEditableDraft ? $policyResolver->forDocument($view) : [],
            abilities: $isEditableDraft ? $policyResolver->abilitiesFor($actorId, $view->document()) : [],
            hideEmptyArticleControls: $this->hideEmptyArticleControls,
            hideEmptySectionControls: $this->hideEmptySectionControls,
        );

        $this->pushed = true;
    }
}
