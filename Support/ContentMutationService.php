<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Http\UploadedFile;
use Studeo\Content\Actions\DiscardDraftAction;
use Studeo\Content\Actions\PromoteDraftAction;
use Studeo\Content\Actions\StartDraftAction;
use Studeo\Content\Actions\UpdateBlockAction;
use Studeo\Content\Actions\UploadContentMediaAction;
use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\Data\DiscardDraftInput;
use Studeo\Content\Data\PromoteDraftInput;
use Studeo\Content\Data\StartDraftInput;
use Studeo\Content\Data\StoredMediaData;
use Studeo\Content\Data\UpdateBlockInput;
use Studeo\Content\Data\UploadContentMediaInput;
use Studeo\Content\Http\HttpCapabilitiesResolver;
use Studeo\Content\Models\Block;
use Studeo\Content\Models\Document;
use Studeo\Content\Rules\FocalCoordinateRule;
use Studeo\Content\Rules\SafeUrlRule;

/**
 * Bridges Livewire scalar editor inputs to core studeo/content draft, block, and media Actions.
 */
final class ContentMutationService
{
    public function __construct(
        private readonly ContentActorResolver $actorResolver,
        private readonly StartDraftAction $startDraftAction,
        private readonly PromoteDraftAction $promoteDraftAction,
        private readonly DiscardDraftAction $discardDraftAction,
        private readonly UpdateBlockAction $updateBlockAction,
        private readonly UploadContentMediaAction $uploadMediaAction,
        private readonly DraftTargetGuard $draftGuard,
        private readonly HttpCapabilitiesResolver $capabilities,
        private readonly ValidationFactory $validator,
        private readonly ConfigRepository $config,
    ) {}

    public function startDraft(string $documentableType, string $documentableId, ?string $blueprintKey = null): Document
    {
        $actorId = $this->requireActorId();
        $input = StartDraftInput::fromValidated([
            'documentable_type' => $documentableType,
            'documentable_id' => $documentableId,
            'blueprint_key' => $blueprintKey,
        ]);

        return ($this->startDraftAction)($input, $actorId);
    }

    public function promoteDraft(string $documentableType, string $documentableId): Document
    {
        $actorId = $this->requireActorId();
        $input = PromoteDraftInput::fromValidated([
            'documentable_type' => $documentableType,
            'documentable_id' => $documentableId,
        ]);

        return ($this->promoteDraftAction)($input, $actorId);
    }

    public function discardDraft(string $documentableType, string $documentableId): bool
    {
        $actorId = $this->requireActorId();
        $input = DiscardDraftInput::fromValidated([
            'documentable_type' => $documentableType,
            'documentable_id' => $documentableId,
        ]);

        return ($this->discardDraftAction)($input, $actorId);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updateBlockPayload(int $blockId, array $payload, ?int $expectedDocumentId = null): Block
    {
        $actorId = $this->requireActorId();
        $this->validateBlockPayload($payload);
        $block = $this->draftGuard->requireDraftBlock($blockId, $expectedDocumentId);
        $input = UpdateBlockInput::fromValidated(['payload' => $payload]);

        return ($this->updateBlockAction)($block, $input, $actorId, $this->capabilities->forBlock($block));
    }

    public function uploadMediaForDocument(int $documentId, mixed $file, ?string $preset = null): StoredMediaData
    {
        $document = $this->draftGuard->requireDraftDocument($documentId);

        return $this->uploadMedia($file, $preset, $document->documentable_type, $document->documentable_id);
    }

    public function uploadMedia(
        mixed $file,
        ?string $preset = null,
        ?string $documentableType = null,
        ?string $documentableId = null,
    ): StoredMediaData {
        $actorId = $this->requireActorId();
        $maxKb = $this->uploadMaxKb();
        $this->validator->make(['file' => $file], [
            'file' => ['required', 'file', "max:{$maxKb}"],
        ])->validate();

        /** @var UploadedFile $file */
        $input = UploadContentMediaInput::fromValidated([
            'source' => $file,
            'preset' => $preset,
            'documentable_type' => $documentableType,
            'documentable_id' => $documentableId,
        ]);

        return ($this->uploadMediaAction)($input, $actorId);
    }

    public function requireActorId(): string
    {
        $actorId = $this->actorResolver->resolveActorId();

        if ($actorId === null || $actorId === '') {
            throw new AuthorizationException('Authentication is required for content mutations.');
        }

        return $actorId;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function validateBlockPayload(array $payload): void
    {
        $this->validator->make(['payload' => $payload], [
            'payload.focal_x' => ['sometimes', 'nullable', new FocalCoordinateRule],
            'payload.focal_y' => ['sometimes', 'nullable', new FocalCoordinateRule],
            'payload.link_url' => ['sometimes', 'nullable', 'string', new SafeUrlRule],
            'payload.url' => ['sometimes', 'nullable', 'string', new SafeUrlRule],
        ])->validate();
    }

    private function uploadMaxKb(): int
    {
        $configured = $this->config->get('content-livewire.upload_max_kb', 10240);

        return is_numeric($configured) ? max(1, (int) $configured) : 10240;
    }
}
