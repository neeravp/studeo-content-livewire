<div data-content-inspector-root>
    @if ($open)
        @php
            $canSaveBlock = in_array($blockType, ['text', 'image', 'list', 'cta', 'embed'], true)
                || ($customEditorView !== null && view()->exists($customEditorView));
        @endphp
        <aside
            data-studeo-scope
            data-content-inspector-drawer
            role="dialog"
            aria-modal="true"
            aria-label="Inspect {{ $blockType }} block"
            class="studeo-content-drawer fixed inset-y-0 right-0 z-50 flex w-full max-w-md flex-col border-l border-(color:--studeo-color-border) bg-(color:--studeo-color-surface) text-(color:--studeo-color-text) shadow-xl"
        >
            <div class="flex items-center justify-between border-b border-(color:--studeo-color-border) px-5 py-4">
                <div class="flex items-center gap-2">
                    <h3 class="text-base font-semibold">Block Inspector</h3>
                    <x-studeo::badge variant="accent">{{ $blockType }}</x-studeo::badge>
                </div>
                <div class="flex items-center gap-2">
                    @if ($canSaveBlock)
                        <x-studeo::button data-content-inspector-header-save size="sm" variant="primary" wire:click="saveBlock">
                            Save
                        </x-studeo::button>
                    @endif
                    <x-studeo::button data-content-inspector-close size="sm" variant="ghost" wire:click="closeDrawer">
                        Close
                    </x-studeo::button>
                </div>
            </div>

            <div class="flex-1 space-y-4 overflow-y-auto p-5">
                @if ($errorMessage !== null)
                    <x-studeo::alert data-content-inspector-error variant="danger">
                        {{ $errorMessage }}
                    </x-studeo::alert>
                @endif

                @if ($blockType === 'text')
                    @include('content-livewire::livewire.partials.inspector-text')
                @elseif ($blockType === 'image')
                    @include('content-livewire::livewire.partials.inspector-image')
                @elseif ($blockType === 'list')
                    @include('content-livewire::livewire.partials.inspector-list')
                @elseif ($blockType === 'cta')
                    @include('content-livewire::livewire.partials.inspector-cta')
                @elseif ($blockType === 'embed')
                    @include('content-livewire::livewire.partials.inspector-embed')
                @else
                    @include('content-livewire::livewire.partials.inspector-custom')
                @endif
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-(color:--studeo-color-border) px-5 py-3">
                <x-studeo::button size="sm" variant="secondary" wire:click="closeDrawer">
                    Cancel
                </x-studeo::button>
                @if ($canSaveBlock)
                    <x-studeo::button data-content-inspector-save size="sm" variant="primary" wire:click="saveBlock">
                        Save changes
                    </x-studeo::button>
                @endif
            </div>
        </aside>
    @endif
</div>
