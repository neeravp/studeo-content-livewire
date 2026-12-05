<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Studeo\Content\Exceptions\ContentException;
use Studeo\ContentLivewire\Support\SectionArticleMutationService;
use Studeo\ContentLivewire\Support\StructuralFormMapper;
use Studeo\ContentLivewire\Support\StructuralStateReader;

/**
 * Slide-over Livewire drawer editing section and article metadata, layout/variant presets, and visibility.
 */
final class StructuralInspectorDrawer extends Component
{
    #[Locked]
    public int $documentId;

    public bool $open = false;

    #[Locked]
    public string $targetType = '';

    #[Locked]
    public ?int $targetId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    #[Locked]
    public bool $canChangeVariant = true;

    #[Locked]
    public bool $canChangeLayout = true;

    #[Locked]
    public bool $canToggleVisibility = true;

    /** @var list<string>|null */
    #[Locked]
    public ?array $editableFields = null;

    /** @var list<string> */
    public array $variantOptions = [];

    /** @var list<string> */
    public array $layoutOptions = [];

    public ?string $errorMessage = null;

    #[On('content-open-structural-inspector')]
    public function openTarget(string $targetType, int $targetId, ?StructuralStateReader $reader = null): void
    {
        $resolved = $reader ?? app(StructuralStateReader::class);

        if ($targetType === 'section') {
            $this->openSection($targetId, $resolved);

            return;
        }

        $this->openArticle($targetId, $resolved);
    }

    public function openSection(int $sectionId, ?StructuralStateReader $reader = null): void
    {
        $resolved = $reader ?? app(StructuralStateReader::class);
        $this->resetTarget('section', $sectionId);
        $loaded = $resolved->loadSectionForm($this->documentId, $sectionId);

        if ($loaded === null) {
            $this->open = false;

            return;
        }

        $this->applyLoadedSection($loaded);
    }

    public function openArticle(int $articleId, ?StructuralStateReader $reader = null): void
    {
        $resolved = $reader ?? app(StructuralStateReader::class);
        $this->resetTarget('article', $articleId);
        $loaded = $resolved->loadArticleForm($this->documentId, $articleId);

        if ($loaded === null) {
            $this->open = false;

            return;
        }

        $this->applyLoadedArticle($loaded);
    }

    #[On('content-preview-toggled')]
    public function closeOnPreview(bool $preview): void
    {
        if ($preview) {
            $this->open = false;
        }
    }

    public function closeDrawer(): void
    {
        $this->open = false;
        $this->errorMessage = null;
    }

    public function save(SectionArticleMutationService $service): void
    {
        if ($this->targetId === null) {
            return;
        }

        $this->errorMessage = null;

        try {
            $this->persistTarget($service, $this->targetId);
            $this->open = false;
            $this->dispatch('content-structure-updated');
            $this->dispatch('content-structure-changed', reload: true);
        } catch (ValidationException|ContentException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function render(): View
    {
        /** @var view-string $viewName */
        $viewName = 'content-livewire::livewire.structural-inspector-drawer';

        return view($viewName);
    }

    private function persistTarget(SectionArticleMutationService $service, int $targetId): void
    {
        if ($this->targetType === 'section') {
            $payload = StructuralFormMapper::toSectionPayload($this->form, $this->canChangeVariant, $this->editableFields, $this->canToggleVisibility);
            $service->updateSection($targetId, $payload, $this->documentId);

            return;
        }

        $payload = StructuralFormMapper::toArticlePayload($this->form, $this->canChangeLayout, $this->editableFields, $this->canToggleVisibility);
        $service->updateArticle($targetId, $payload, $this->documentId);
    }

    /**
     * @param  array{form: array<string, mixed>, canChangeVariant: bool, canToggleVisibility: bool, editableFields: list<string>|null, variantOptions: list<string>}  $loaded
     */
    private function applyLoadedSection(array $loaded): void
    {
        $this->form = $loaded['form'];
        $this->canChangeVariant = $loaded['canChangeVariant'];
        $this->canToggleVisibility = $loaded['canToggleVisibility'];
        $this->editableFields = $loaded['editableFields'];
        $this->variantOptions = $loaded['variantOptions'];
        $this->open = true;
    }

    /**
     * @param  array{form: array<string, mixed>, canChangeLayout: bool, canToggleVisibility: bool, editableFields: list<string>|null, layoutOptions: list<string>, variantOptions: list<string>}  $loaded
     */
    private function applyLoadedArticle(array $loaded): void
    {
        $this->form = $loaded['form'];
        $this->canChangeLayout = $loaded['canChangeLayout'];
        $this->canToggleVisibility = $loaded['canToggleVisibility'];
        $this->editableFields = $loaded['editableFields'];
        $this->layoutOptions = $loaded['layoutOptions'];
        $this->variantOptions = $loaded['variantOptions'];
        $this->open = true;
    }

    private function resetTarget(string $type, int $id): void
    {
        $this->errorMessage = null;
        $this->targetType = $type;
        $this->targetId = $id;
        $this->resetCapabilities();
    }

    private function resetCapabilities(): void
    {
        $this->canChangeVariant = true;
        $this->canChangeLayout = true;
        $this->canToggleVisibility = true;
        $this->editableFields = null;
        $this->variantOptions = [];
        $this->layoutOptions = [];
    }
}
