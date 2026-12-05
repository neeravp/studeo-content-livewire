<div
    data-studeo-scope
    data-content-draft-bar
    @if ($reloadOnDraftChange) data-content-reload-on-draft="true" @endif
    class="studeo-content-editor-bar mb-4 flex flex-wrap items-center justify-between gap-3 rounded-(--studeo-radius-container) border px-4 py-2.5"
>
    <div class="flex flex-wrap items-center gap-2">
        <x-studeo::badge data-content-draft-status :variant="$hasDraft ? 'warning' : 'success'" :dot="true">
            {{ $hasDraft ? 'Draft' : 'Published' }}
        </x-studeo::badge>
        <span class="text-xs text-(color:--studeo-color-text-muted)">v{{ $version }}</span>
        @if (! $hasDraft && ($abilities['can_create'] ?? false))
            <span data-content-draft-readonly-hint class="text-xs text-(color:--studeo-color-text-muted)">
                Start a draft to edit this page.
            </span>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @if (! $hasDraft && ($abilities['can_create'] ?? false))
            <x-studeo::button data-content-draft-start size="sm" variant="primary" wire:click="startDraft">
                Start Draft
            </x-studeo::button>
        @endif

        @if ($hasDraft)
            <x-studeo::button data-content-preview-toggle size="sm" variant="secondary" wire:click="togglePreview">
                {{ $preview ? 'Exit Preview' : 'Preview' }}
            </x-studeo::button>
        @endif

        @if ($hasDraft && ! $preview && ($abilities['can_publish'] ?? false))
            <x-studeo::button data-content-publish-trigger size="sm" variant="primary" wire:click="openConfirm('publish')">
                Publish
            </x-studeo::button>
        @endif

        @if ($hasDraft && ! $preview && ($abilities['can_discard'] ?? false))
            <x-studeo::button data-content-discard-trigger size="sm" variant="danger" wire:click="openConfirm('discard')">
                Discard Draft
            </x-studeo::button>
        @endif
    </div>

    @if ($errorMessage !== null)
        <x-studeo::alert data-content-draft-error variant="danger" class="basis-full">
            {{ $errorMessage }}
        </x-studeo::alert>
    @endif

    @if ($confirmMode !== null)
        <x-studeo::dialog wire:key="draft-confirm-{{ $confirmMode }}" :open="true" size="sm">
            <x-slot:title>
                {{ $confirmMode === 'publish' ? 'Publish draft changes?' : 'Discard draft changes?' }}
            </x-slot:title>

            <p class="text-sm text-(color:--studeo-color-text-muted)">
                {{
                    $confirmMode === 'publish'
                        ? 'Publishing promotes the current draft to the live published document.'
                        : 'Discarding permanently deletes the current draft and reverts to the published version.'
                }}
            </p>

            <x-slot:footer>
                <x-studeo::button size="sm" variant="secondary" wire:click="cancelConfirm">
                    Cancel
                </x-studeo::button>
                @if ($confirmMode === 'publish')
                    <x-studeo::button data-content-publish-confirm size="sm" variant="primary" wire:click="confirmAction">
                        Confirm Publish
                    </x-studeo::button>
                @else
                    <x-studeo::button data-content-discard-confirm size="sm" variant="danger" wire:click="confirmAction">
                        Confirm Discard
                    </x-studeo::button>
                @endif
            </x-slot:footer>
        </x-studeo::dialog>
    @endif
</div>
