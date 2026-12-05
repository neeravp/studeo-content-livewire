<div data-content-block="{{ $blockKey ?? (string) $blockId }}" data-content-block-type="text">
    @if (filled($title))
        <h3 data-content-text-title>{{ $title }}</h3>
    @endif

    @if (! $canEdit)
        @if ($format === 'plain')
            <p data-content-text-body>{{ $content }}</p>
        @else
            <div data-content-text-body>{!! $renderedHtml !!}</div>
        @endif
    @elseif (! $editing)
        <div>
            @if ($format === 'plain')
                <p data-content-text-body>{{ $content }}</p>
            @else
                <div data-content-text-body>{!! $renderedHtml !!}</div>
            @endif

            <div data-studeo-scope class="mt-2 flex flex-wrap items-center gap-2">
                <x-studeo::button data-content-inline-trigger="{{ $blockId }}" size="sm" variant="secondary" wire:click="startEditing">
                    Edit text
                </x-studeo::button>
                <x-studeo::button data-content-inspect-trigger="{{ $blockId }}" size="sm" variant="ghost" wire:click="openInspector">
                    Inspect
                </x-studeo::button>
            </div>
        </div>
    @else
        <div
            data-studeo-scope
            data-content-inline-input="{{ $blockId }}"
            class="space-y-2 rounded-(--studeo-radius-container) border border-(color:--studeo-color-border) bg-(color:--studeo-color-surface) p-3"
        >
            <x-studeo::textarea
                wire:model="content"
                rows="4"
                label="Content"
            >{{ $content }}</x-studeo::textarea>

            @if ($errorMessage !== null)
                <x-studeo::alert variant="danger">{{ $errorMessage }}</x-studeo::alert>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <x-studeo::button data-content-inline-save="{{ $blockId }}" size="sm" variant="primary" wire:click="save">
                        Save
                    </x-studeo::button>
                    <x-studeo::button data-content-inline-cancel="{{ $blockId }}" size="sm" variant="secondary" wire:click="cancelEditing">
                        Cancel
                    </x-studeo::button>
                </div>
                <x-studeo::button data-content-inspect-trigger="{{ $blockId }}" size="sm" variant="ghost" wire:click="openInspector">
                    Edit title &amp; format
                </x-studeo::button>
            </div>
        </div>
    @endif
</div>
