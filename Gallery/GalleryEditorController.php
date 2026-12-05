<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Gallery;

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;
use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\DocumentView;
use Studeo\Content\Queries\GetDraftDocumentViewQuery;
use Studeo\Content\Queries\GetPublishedDocumentViewQuery;
use Studeo\ContentLivewire\Support\SectionPolicyResolver;

/**
 * Renders the persisted local/testing interactive editor showcase using dual-mode Blade components.
 */
final class GalleryEditorController
{
    public function __invoke(
        string $slug,
        Request $request,
        EditorFixtureSeeder $seeder,
        ContentActorResolver $actorResolver,
        SectionPolicyResolver $policyResolver,
        GetDraftDocumentViewQuery $draftQuery,
        GetPublishedDocumentViewQuery $publishedQuery,
        ResponseFactory $responses,
        Redirector $redirector,
    ): Response|RedirectResponse {
        if ($request->boolean('reset')) {
            $seeder->ensureSeeded($slug, true);

            return $redirector->route('content-livewire-gallery.editor', ['slug' => $slug]);
        }

        $seeder->ensureSeeded($slug);
        $actorId = $actorResolver->resolveActorId();
        $view = $this->resolveView($slug, $actorId, $policyResolver, $draftQuery, $publishedQuery);

        /** @var view-string $viewName */
        $viewName = 'content-livewire::gallery.editor';

        return $responses->view($viewName, [
            'slug' => $slug,
            'documentView' => $view,
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function resolveView(
        string $slug,
        ?string $actorId,
        SectionPolicyResolver $policyResolver,
        GetDraftDocumentViewQuery $draftQuery,
        GetPublishedDocumentViewQuery $publishedQuery,
    ): ?DocumentView {
        $published = $publishedQuery(EditorFixtureSeeder::DOCUMENTABLE_TYPE, $slug);
        $subject = ['documentable_type' => EditorFixtureSeeder::DOCUMENTABLE_TYPE, 'documentable_id' => $slug];

        if ($actorId === null || $actorId === '' || ! $policyResolver->canEdit($actorId, $subject)) {
            return $published;
        }

        return $draftQuery(EditorFixtureSeeder::DOCUMENTABLE_TYPE, $slug, $actorId, includeHidden: true) ?? $published;
    }
}
