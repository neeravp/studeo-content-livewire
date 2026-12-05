<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Gallery;

use Studeo\Content\Actions\CreateArticleAction;
use Studeo\Content\Actions\CreateBlockAction;
use Studeo\Content\Actions\CreateDocumentAction;
use Studeo\Content\Actions\CreateListItemAction;
use Studeo\Content\Actions\CreateSectionAction;
use Studeo\Content\Actions\StampRepeatableArticleAction;
use Studeo\Content\Actions\StartDraftAction;
use Studeo\Content\Actions\SyncDocumentBlueprintAction;
use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\Data\CreateArticleInput;
use Studeo\Content\Data\CreateBlockInput;
use Studeo\Content\Data\CreateDocumentInput;
use Studeo\Content\Data\CreateListItemInput;
use Studeo\Content\Data\CreateSectionInput;
use Studeo\Content\Data\StampRepeatableArticleInput;
use Studeo\Content\Data\StartDraftInput;
use Studeo\Content\Data\SyncDocumentBlueprintInput;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Models\Article;
use Studeo\Content\Models\Document;
use Studeo\Content\Models\ListBlock;
use Studeo\Content\Services\BlueprintRegistry;
use Studeo\Content\Services\DocumentViewCache;

/**
 * Seeds or resets persisted editorial, repeatable, and freeform fixtures for the local/testing gallery.
 */
final class EditorFixtureSeeder
{
    public const string DOCUMENTABLE_TYPE = 'gallery-editorial';

    private const string SEED_ACTOR = 'gallery-seeder';

    public function __construct(
        private readonly CreateDocumentAction $createDocument,
        private readonly CreateSectionAction $createSection,
        private readonly CreateArticleAction $createArticle,
        private readonly CreateBlockAction $createBlock,
        private readonly CreateListItemAction $createListItem,
        private readonly SyncDocumentBlueprintAction $syncBlueprint,
        private readonly StampRepeatableArticleAction $stampArticle,
        private readonly StartDraftAction $startDraft,
        private readonly BlueprintRegistry $blueprints,
        private readonly ContentActorResolver $actorResolver,
        private readonly DocumentViewCache $cache,
    ) {}

    public function ensureSeeded(string $slug, bool $reset = false): void
    {
        if ($reset) {
            Document::query()->forDocumentable(self::DOCUMENTABLE_TYPE, $slug)->delete();
            $this->cache->forgetAllStates(self::DOCUMENTABLE_TYPE, $slug);
        }

        if (Document::query()->forDocumentable(self::DOCUMENTABLE_TYPE, $slug)->exists()) {
            return;
        }

        $actorId = $this->actorResolver->resolveActorId() ?? self::SEED_ACTOR;
        $this->seedSlug($slug, $actorId);
    }

    private function seedSlug(string $slug, string $actorId): void
    {
        match ($slug) {
            'repeatable' => $this->seedRepeatable($slug, $actorId),
            'freeform' => $this->seedFreeform($slug, $actorId),
            default => $this->seedPublishedEditorial($slug, $actorId),
        };
    }

    private function seedPublishedEditorial(string $slug, string $actorId): void
    {
        $document = $this->createPublishedDocument($slug, null, $actorId);
        $section = ($this->createSection)($document, CreateSectionInput::fromValidated([
            'key' => 'hero',
            'heading' => 'Editorial Workspace',
        ]), $actorId);
        $article = ($this->createArticle)($section, CreateArticleInput::fromValidated([
            'key' => 'lead',
            'layout' => 'default',
        ]), $actorId);

        $this->seedBlocks($article->id, $actorId);
    }

    private function seedRepeatable(string $slug, string $actorId): void
    {
        GalleryBlueprints::register($this->blueprints);
        $document = $this->createPublishedDocument($slug, GalleryBlueprints::REPEATABLE_KEY, $actorId);
        ($this->syncBlueprint)($document, SyncDocumentBlueprintInput::fromValidated(), $actorId);

        $itemsSection = $document->sections()->where('key', 'items')->firstOrFail();
        ($this->stampArticle)($itemsSection, StampRepeatableArticleInput::fromValidated(['heading' => 'Second Item']), $actorId);
        ($this->startDraft)(StartDraftInput::fromValidated([
            'documentable_type' => self::DOCUMENTABLE_TYPE,
            'documentable_id' => $slug,
        ]), $actorId);
    }

    private function seedFreeform(string $slug, string $actorId): void
    {
        $document = $this->createPublishedDocument($slug, null, $actorId);
        $intro = ($this->createSection)($document, CreateSectionInput::fromValidated([
            'key' => 'intro',
            'heading' => 'Intro Section',
        ]), $actorId);
        $lead = ($this->createArticle)($intro, CreateArticleInput::fromValidated([
            'key' => 'lead',
            'heading' => 'Lead Story',
            'layout' => 'default',
        ]), $actorId);
        $this->seedFreeformBlocks($lead, $actorId);

        $details = ($this->createSection)($document, CreateSectionInput::fromValidated([
            'key' => 'details',
            'heading' => 'Details Section',
        ]), $actorId);
        $more = ($this->createArticle)($details, CreateArticleInput::fromValidated([
            'key' => 'more',
            'heading' => 'Additional Details',
            'layout' => 'default',
        ]), $actorId);
        ($this->createBlock)($more, CreateBlockInput::fromValidated([
            'type' => 'text',
            'slot' => 'default',
            'key' => 'body',
            'payload' => ['title' => 'Details', 'content' => 'Secondary section copy.', 'format' => 'plain'],
        ]), $actorId);

        ($this->startDraft)(StartDraftInput::fromValidated([
            'documentable_type' => self::DOCUMENTABLE_TYPE,
            'documentable_id' => $slug,
        ]), $actorId);
    }

    private function createPublishedDocument(string $slug, ?string $blueprintKey, string $actorId): Document
    {
        return ($this->createDocument)(CreateDocumentInput::fromValidated([
            'documentable_type' => self::DOCUMENTABLE_TYPE,
            'documentable_id' => $slug,
            'state' => DocumentState::Published->value,
            'blueprint_key' => $blueprintKey,
        ]), $actorId);
    }

    private function seedFreeformBlocks(Article $article, string $actorId): void
    {
        ($this->createBlock)($article, CreateBlockInput::fromValidated([
            'type' => 'text',
            'slot' => 'default',
            'key' => 'headline',
            'payload' => ['title' => 'Freeform Workspace', 'content' => 'Composable section copy.', 'format' => 'plain'],
        ]), $actorId);

        ($this->createBlock)($article, CreateBlockInput::fromValidated([
            'type' => 'cta',
            'slot' => 'default',
            'key' => 'primary_cta',
            'payload' => ['label' => 'Read Guide', 'url' => '/guide'],
        ]), $actorId);
    }

    private function seedBlocks(int $articleId, string $actorId): void
    {
        $article = Article::query()->whereKey($articleId)->firstOrFail();

        ($this->createBlock)($article, CreateBlockInput::fromValidated([
            'type' => 'text',
            'slot' => 'default',
            'key' => 'intro',
            'payload' => [
                'title' => 'Editorial Headline',
                'content' => 'Original published copy.',
                'format' => 'plain',
            ],
        ]), $actorId);

        ($this->createBlock)($article, CreateBlockInput::fromValidated([
            'type' => 'image',
            'slot' => 'default',
            'key' => 'banner',
            'payload' => ['alt_text' => 'Editorial banner', 'focal_x' => 50, 'focal_y' => 50, 'lightbox' => false],
        ]), $actorId);

        $listBlock = ($this->createBlock)($article, CreateBlockInput::fromValidated([
            'type' => 'list',
            'slot' => 'default',
            'key' => 'steps',
            'payload' => ['title' => 'Editorial Checklist', 'variant' => 'bullet'],
        ]), $actorId);

        $this->seedListItems($listBlock->id, $actorId);

        ($this->createBlock)($article, CreateBlockInput::fromValidated([
            'type' => 'cta',
            'slot' => 'default',
            'key' => 'action',
            'payload' => ['label' => 'Back to Gallery', 'url' => '/content-livewire-gallery'],
        ]), $actorId);
    }

    private function seedListItems(int $blockId, string $actorId): void
    {
        $listModel = ListBlock::query()->where('block_id', $blockId)->firstOrFail();

        ($this->createListItem)($listModel, CreateListItemInput::fromValidated([
            'label' => 'First step',
            'body' => 'Initial checklist item.',
        ]), $actorId);

        ($this->createListItem)($listModel, CreateListItemInput::fromValidated([
            'label' => 'Second step',
            'body' => 'Secondary checklist item.',
        ]), $actorId);
    }
}
