<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Exceptions\ContentNotFoundException;
use Studeo\Content\Exceptions\StateConflictException;
use Studeo\Content\Http\HttpResourceLocator;
use Studeo\Content\Models\Article;
use Studeo\Content\Models\Block;
use Studeo\Content\Models\Document;
use Studeo\Content\Models\ListBlock;
use Studeo\Content\Models\ListItem;
use Studeo\Content\Models\Section;
use Studeo\Content\Services\ContentMutationGuard;

/**
 * Verifies mutation targets belong to an active draft document and optionally match an expected document ID.
 */
final class DraftTargetGuard
{
    public function __construct(
        private readonly HttpResourceLocator $locator,
        private readonly ContentMutationGuard $guard,
    ) {}

    public function requireDraftDocument(int $documentId): Document
    {
        $document = $this->locator->document($documentId);

        if ($document->state !== DocumentState::Draft) {
            throw StateConflictException::unexpectedState(DocumentState::Draft, $document->state);
        }

        return $document;
    }

    public function requireDraftSection(int $sectionId, ?int $expectedDocumentId = null): Section
    {
        $section = $this->locator->section($sectionId);

        if ($this->mismatchesExpected($section->document_id, $expectedDocumentId)) {
            throw ContentNotFoundException::section();
        }

        $this->requireDraftDocument($section->document_id);

        return $section;
    }

    public function requireDraftArticle(int $articleId, ?int $expectedDocumentId = null): Article
    {
        $article = $this->locator->article($articleId);
        $documentId = $this->guard->documentIdForArticle($article->id);

        if ($this->mismatchesExpected($documentId, $expectedDocumentId)) {
            throw ContentNotFoundException::article();
        }

        $this->requireDraftDocument($documentId);

        return $article;
    }

    public function requireDraftBlock(int $blockId, ?int $expectedDocumentId = null): Block
    {
        $block = $this->locator->block($blockId);
        $documentId = $this->guard->documentIdForBlock($block->id);

        if ($this->mismatchesExpected($documentId, $expectedDocumentId)) {
            throw ContentNotFoundException::block();
        }

        $this->requireDraftDocument($documentId);

        return $block;
    }

    public function requireDraftListBlock(int $blockId, ?int $expectedDocumentId = null): ListBlock
    {
        $this->requireDraftBlock($blockId, $expectedDocumentId);

        return $this->locator->listBlockForBlock($blockId);
    }

    public function requireDraftListItem(int $listItemId, ?int $expectedBlockId = null, ?int $expectedDocumentId = null): ListItem
    {
        $item = $this->locator->listItem($listItemId);
        $blockId = $this->guard->blockIdForListBlock($item->list_block_id);

        if ($this->mismatchesExpected($blockId, $expectedBlockId)) {
            throw ContentNotFoundException::listItem();
        }

        $this->requireDraftBlock($blockId, $expectedDocumentId);

        return $item;
    }

    private function mismatchesExpected(int $actualId, ?int $expectedId): bool
    {
        return $expectedId !== null && $actualId !== $expectedId;
    }
}
