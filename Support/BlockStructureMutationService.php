<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Studeo\Content\Actions\CreateBlockAction;
use Studeo\Content\Actions\DeleteBlockAction;
use Studeo\Content\Actions\ReorderBlocksAction;
use Studeo\Content\Actions\UpdateBlockAction;
use Studeo\Content\Data\CreateBlockInput;
use Studeo\Content\Data\ReorderBlocksInput;
use Studeo\Content\Data\UpdateBlockInput;
use Studeo\Content\Http\HttpCapabilitiesResolver;
use Studeo\Content\Models\Block;
use Studeo\Content\Services\BlockTypeRegistry;

/**
 * Bridges Livewire structural block actions (create, visibility, reorder, delete) and section block-type allowlists.
 */
final class BlockStructureMutationService
{
    public function __construct(
        private readonly ContentMutationService $mutations,
        private readonly DraftTargetGuard $draftGuard,
        private readonly HttpCapabilitiesResolver $capabilities,
        private readonly CreateBlockAction $createBlockAction,
        private readonly UpdateBlockAction $updateBlockAction,
        private readonly ReorderBlocksAction $reorderBlocksAction,
        private readonly DeleteBlockAction $deleteBlockAction,
        private readonly BlockTypeRegistry $blockTypes,
        private readonly EmbedViewRegistry $embeds,
        private readonly SectionPolicyResolver $policyResolver,
    ) {}

    public function createBlock(
        int $articleId,
        string $type,
        string $slot = 'default',
        string $embedProvider = '',
        ?int $expectedDocumentId = null,
    ): Block {
        $actorId = $this->mutations->requireActorId();
        $article = $this->draftGuard->requireDraftArticle($articleId, $expectedDocumentId);
        $input = CreateBlockInput::fromValidated([
            'type' => $type,
            'slot' => $slot,
            'payload' => $this->defaultPayloadFor($type, $embedProvider),
        ]);

        return ($this->createBlockAction)($article, $input, $actorId, $this->capabilities->forArticle($article));
    }

    public function toggleBlockVisibility(int $blockId, bool $isVisible, ?int $expectedDocumentId = null): Block
    {
        $actorId = $this->mutations->requireActorId();
        $block = $this->draftGuard->requireDraftBlock($blockId, $expectedDocumentId);
        $input = UpdateBlockInput::fromValidated(['is_visible' => $isVisible]);

        return ($this->updateBlockAction)($block, $input, $actorId, $this->capabilities->forBlock($block));
    }

    /**
     * @param  list<int>  $blockIds
     */
    public function reorderBlocks(int $articleId, string $slot, array $blockIds, ?int $expectedDocumentId = null): bool
    {
        $actorId = $this->mutations->requireActorId();
        $article = $this->draftGuard->requireDraftArticle($articleId, $expectedDocumentId);
        $input = ReorderBlocksInput::fromValidated(['slot' => $slot, 'block_ids' => $blockIds]);

        return ($this->reorderBlocksAction)($article, $input, $actorId, $this->capabilities->forArticle($article));
    }

    public function deleteBlock(int $blockId, ?int $expectedDocumentId = null): bool
    {
        $actorId = $this->mutations->requireActorId();
        $block = $this->draftGuard->requireDraftBlock($blockId, $expectedDocumentId);

        return ($this->deleteBlockAction)($block, $actorId, $this->capabilities->forBlock($block));
    }

    /**
     * @return list<string>
     */
    public function allowedBlockTypesForSection(?string $blueprintKey, ?string $sectionKey): array
    {
        $policy = $this->policyResolver->forSection($blueprintKey, $sectionKey);
        $allowed = $policy->capabilities->allowedBlockTypes;
        $embedsEnabled = $this->embeds->isEnabled();

        return array_values(array_filter(
            $this->blockTypes->types(),
            fn (string $type): bool => $this->isBlockTypeSelectable($type, $allowed, $embedsEnabled),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultPayloadFor(string $type, string $embedProvider = ''): array
    {
        return match ($type) {
            'text' => ['title' => null, 'content' => 'New text block', 'format' => 'plain'],
            'list' => ['title' => null, 'intro' => null, 'outro' => null, 'variant' => 'bullet'],
            'image' => ['alt_text' => '', 'focal_x' => 50, 'focal_y' => 50, 'lightbox' => false],
            'cta' => ['label' => 'Learn more', 'url' => '/', 'target' => '_self'],
            'embed' => ['provider' => trim($embedProvider), 'reference' => null, 'params' => []],
            default => $this->customDefaultPayload($type),
        };
    }

    /**
     * @param  list<string>|null  $allowed
     */
    private function isBlockTypeSelectable(string $type, ?array $allowed, bool $embedsEnabled): bool
    {
        if ($type === 'embed' && ! $embedsEnabled) {
            return false;
        }

        return $allowed === null || in_array($type, $allowed, true);
    }

    /**
     * @return array<string, mixed>
     */
    private function customDefaultPayload(string $type): array
    {
        return $this->blockTypes->has($type) ? $this->blockTypes->get($type)->defaultPayload() : [];
    }
}
