<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Studeo\Content\Actions\CreateArticleAction;
use Studeo\Content\Actions\CreateSectionAction;
use Studeo\Content\Actions\DeleteArticleAction;
use Studeo\Content\Actions\DeleteSectionAction;
use Studeo\Content\Actions\ReorderArticlesAction;
use Studeo\Content\Actions\ReorderSectionsAction;
use Studeo\Content\Actions\StampRepeatableArticleAction;
use Studeo\Content\Actions\UpdateArticleAction;
use Studeo\Content\Actions\UpdateSectionAction;
use Studeo\Content\Data\CreateArticleInput;
use Studeo\Content\Data\CreateSectionInput;
use Studeo\Content\Data\ReorderArticlesInput;
use Studeo\Content\Data\ReorderSectionsInput;
use Studeo\Content\Data\StampRepeatableArticleInput;
use Studeo\Content\Data\UpdateArticleInput;
use Studeo\Content\Data\UpdateSectionInput;
use Studeo\Content\Http\HttpCapabilitiesResolver;
use Studeo\Content\Models\Article;
use Studeo\Content\Models\Section;

/**
 * Bridges Livewire scalar inputs to core studeo/content section and article structural Actions.
 */
final class SectionArticleMutationService
{
    public function __construct(
        private readonly ContentMutationService $mutations,
        private readonly DraftTargetGuard $draftGuard,
        private readonly HttpCapabilitiesResolver $capabilities,
        private readonly CreateSectionAction $createSectionAction,
        private readonly UpdateSectionAction $updateSectionAction,
        private readonly ReorderSectionsAction $reorderSectionsAction,
        private readonly DeleteSectionAction $deleteSectionAction,
        private readonly CreateArticleAction $createArticleAction,
        private readonly StampRepeatableArticleAction $stampArticleAction,
        private readonly UpdateArticleAction $updateArticleAction,
        private readonly ReorderArticlesAction $reorderArticlesAction,
        private readonly DeleteArticleAction $deleteArticleAction,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createSection(int $documentId, array $payload): Section
    {
        $actorId = $this->mutations->requireActorId();
        $document = $this->draftGuard->requireDraftDocument($documentId);
        $input = CreateSectionInput::fromValidated($payload);

        return ($this->createSectionAction)($document, $input, $actorId, $this->capabilities->forDocument($document));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updateSection(int $sectionId, array $payload, ?int $expectedDocumentId = null): Section
    {
        $actorId = $this->mutations->requireActorId();
        $section = $this->draftGuard->requireDraftSection($sectionId, $expectedDocumentId);
        $input = UpdateSectionInput::fromValidated($payload);

        return ($this->updateSectionAction)($section, $input, $actorId, $this->capabilities->forSection($section));
    }

    /**
     * @param  list<int>  $sectionIds
     */
    public function reorderSections(int $documentId, array $sectionIds): bool
    {
        $actorId = $this->mutations->requireActorId();
        $document = $this->draftGuard->requireDraftDocument($documentId);
        $input = ReorderSectionsInput::fromValidated(['section_ids' => $sectionIds]);

        return ($this->reorderSectionsAction)($document, $input, $actorId, $this->capabilities->forDocument($document));
    }

    public function deleteSection(int $sectionId, ?int $expectedDocumentId = null): bool
    {
        $actorId = $this->mutations->requireActorId();
        $section = $this->draftGuard->requireDraftSection($sectionId, $expectedDocumentId);

        return ($this->deleteSectionAction)($section, $actorId, $this->capabilities->forSection($section));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createArticle(int $sectionId, array $payload, ?int $expectedDocumentId = null): Article
    {
        $actorId = $this->mutations->requireActorId();
        $section = $this->draftGuard->requireDraftSection($sectionId, $expectedDocumentId);
        $input = CreateArticleInput::fromValidated($payload);

        return ($this->createArticleAction)($section, $input, $actorId, $this->capabilities->forSection($section));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function stampRepeatableArticle(int $sectionId, array $payload = [], ?int $expectedDocumentId = null): Article
    {
        $actorId = $this->mutations->requireActorId();
        $section = $this->draftGuard->requireDraftSection($sectionId, $expectedDocumentId);
        $input = StampRepeatableArticleInput::fromValidated($payload);

        return ($this->stampArticleAction)($section, $input, $actorId);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updateArticle(int $articleId, array $payload, ?int $expectedDocumentId = null): Article
    {
        $actorId = $this->mutations->requireActorId();
        $article = $this->draftGuard->requireDraftArticle($articleId, $expectedDocumentId);
        $input = UpdateArticleInput::fromValidated($payload);

        return ($this->updateArticleAction)($article, $input, $actorId, $this->capabilities->forArticle($article));
    }

    /**
     * @param  list<int>  $articleIds
     */
    public function reorderArticles(int $sectionId, array $articleIds, ?int $expectedDocumentId = null): bool
    {
        $actorId = $this->mutations->requireActorId();
        $section = $this->draftGuard->requireDraftSection($sectionId, $expectedDocumentId);
        $input = ReorderArticlesInput::fromValidated(['article_ids' => $articleIds]);

        return ($this->reorderArticlesAction)($section, $input, $actorId, $this->capabilities->forSection($section));
    }

    public function deleteArticle(int $articleId, ?int $expectedDocumentId = null): bool
    {
        $actorId = $this->mutations->requireActorId();
        $article = $this->draftGuard->requireDraftArticle($articleId, $expectedDocumentId);

        return ($this->deleteArticleAction)($article, $actorId, $this->capabilities->forArticle($article));
    }
}
