@php
    $allowedTypes = $section['allowed_block_types'] ?? [];
    $visibleBlocks = $preview
        ? array_values(array_filter($slotBlocks, static fn (array $b): bool => (bool) ($b['is_visible'] ?? true)))
        : $slotBlocks;
    $showAddBar = ! $preview && ($article['can_add_block'] ?? false) && $allowedTypes !== [];
    $showStrip = ! $preview && (
        ($article['can_update_block'] ?? false)
        || ($article['can_reorder_block'] ?? false)
        || ($article['can_delete_block'] ?? false)
    );
    $fallbackType = $allowedTypes[0] ?? 'text';
    $selectedType = $newBlockTypes[$article['id']][$slotName] ?? $fallbackType;
@endphp
@if ($visibleBlocks !== [] || $showAddBar)
    <div data-content-slot="{{ $slotName }}" wire:key="canvas-slot-{{ $article['id'] }}-{{ $slotName }}">
        @foreach ($visibleBlocks as $blockIndex => $block)
            @php
                $blockVisible = (bool) ($block['is_visible'] ?? true);
            @endphp
            <div
                @if ($showStrip) data-content-block-item @endif
                @if ($showStrip && ! $blockVisible) data-content-hidden="true" @endif
                @if ($showStrip) class="space-y-1.5" @endif
                wire:key="canvas-block-item-{{ $block['id'] }}"
            >
                @if ($showStrip)
                    <div
                        data-studeo-scope
                        data-content-block-controls
                        class="studeo-content-structural-bar flex flex-wrap items-center justify-between gap-2 rounded-(--studeo-radius-control) border px-2.5 py-1 text-xs"
                    >
                        <div class="flex items-center gap-1.5">
                            <x-studeo::badge variant="neutral" size="sm">{{ $block['type'] }}</x-studeo::badge>
                            @if (! $blockVisible)
                                <x-studeo::badge data-content-block-hidden-badge variant="warning" size="sm">Hidden</x-studeo::badge>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-1">
                            @if ($article['can_update_block'] ?? false)
                                <x-studeo::button
                                    data-content-toggle-block-visibility
                                    size="sm"
                                    variant="ghost"
                                    wire:click="toggleBlockVisibility({{ $block['id'] }}, {{ $blockVisible ? 'false' : 'true' }})"
                                >
                                    {{ $blockVisible ? 'Hide' : 'Show' }}
                                </x-studeo::button>
                            @endif
                            @if ($article['can_reorder_block'] ?? false)
                                <x-studeo::button
                                    data-content-block-move-up
                                    size="sm"
                                    variant="ghost"
                                    :disabled="$blockIndex === 0"
                                    wire:click="moveBlock({{ $article['id'] }}, '{{ $slotName }}', {{ $block['id'] }}, 'up')"
                                >
                                    Up
                                </x-studeo::button>
                                <x-studeo::button
                                    data-content-block-move-down
                                    size="sm"
                                    variant="ghost"
                                    :disabled="$blockIndex >= (count($visibleBlocks) - 1)"
                                    wire:click="moveBlock({{ $article['id'] }}, '{{ $slotName }}', {{ $block['id'] }}, 'down')"
                                >
                                    Down
                                </x-studeo::button>
                            @endif
                            @if ($article['can_delete_block'] ?? false)
                                @if ($confirmDeleteBlockId !== $block['id'])
                                    <x-studeo::button
                                        data-content-delete-block
                                        size="sm"
                                        variant="danger"
                                        wire:click="requestDeleteBlock({{ $block['id'] }})"
                                    >
                                        Delete
                                    </x-studeo::button>
                                @else
                                    <x-studeo::button
                                        data-content-delete-block-confirm
                                        size="sm"
                                        variant="danger"
                                        wire:click="confirmDeleteBlock({{ $block['id'] }})"
                                    >
                                        Confirm
                                    </x-studeo::button>
                                    <x-studeo::button
                                        size="sm"
                                        variant="ghost"
                                        wire:click="cancelDeleteBlock"
                                    >
                                        Cancel
                                    </x-studeo::button>
                                @endif
                            @endif
                        </div>
                    </div>
                @endif

                @if ($block['type'] === 'text')
                    <livewire:content-livewire.inline-text-editor
                        :document-id="$documentId"
                        :block-id="$block['id']"
                        :section-key="$section['key']"
                        :preview="$preview"
                        :key="'inline-text-'.$block['id']"
                    />
                @else
                    <livewire:content-livewire.block-live-frame
                        :document-id="$documentId"
                        :block-id="$block['id']"
                        :section-key="$section['key']"
                        :preview="$preview"
                        :key="'block-frame-'.$block['id']"
                    />
                @endif
            </div>
        @endforeach

        @if ($showAddBar)
            <div
                data-studeo-scope
                data-content-add-block-bar
                class="mt-3 flex flex-wrap items-end gap-2 rounded-(--studeo-radius-control) border border-dashed border-(color:--studeo-color-border-strong) p-2.5"
            >
                <x-studeo::select
                    data-content-add-block-type
                    size="sm"
                    label="Block type"
                    :options="$allowedTypes"
                    :value="$selectedType"
                    wire:model.live="newBlockTypes.{{ $article['id'] }}.{{ $slotName }}"
                />

                @if ($selectedType === 'embed')
                    <x-studeo::input
                        data-content-add-block-embed-provider
                        size="sm"
                        label="Embed provider"
                        wire:model="newEmbedProviders.{{ $article['id'] }}.{{ $slotName }}"
                    />
                @endif

                <x-studeo::button
                    data-content-add-block
                    size="sm"
                    variant="secondary"
                    wire:click="addBlock({{ $article['id'] }}, '{{ $slotName }}', '{{ $fallbackType }}')"
                >
                    Add Block
                </x-studeo::button>
            </div>
        @endif
    </div>
@endif
