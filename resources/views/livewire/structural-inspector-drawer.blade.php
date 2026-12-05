<div data-content-structural-inspector-root>
    @if ($open)
        <aside
            data-studeo-scope
            data-content-structural-drawer
            role="dialog"
            aria-modal="true"
            aria-label="{{ $targetType === 'section' ? 'Inspect section' : 'Inspect article' }}"
            class="studeo-content-drawer fixed inset-y-0 right-0 z-50 flex w-full max-w-md flex-col border-l border-(color:--studeo-color-border) bg-(color:--studeo-color-surface) text-(color:--studeo-color-text) shadow-xl"
        >
            <div class="flex items-center justify-between border-b border-(color:--studeo-color-border) px-5 py-4">
                <div class="flex items-center gap-2">
                    <h3 class="text-base font-semibold">
                        {{ $targetType === 'section' ? 'Section Inspector' : 'Article Inspector' }}
                    </h3>
                    <x-studeo::badge variant="accent">{{ $targetType }}</x-studeo::badge>
                </div>
                <x-studeo::button data-content-structural-close size="sm" variant="ghost" wire:click="closeDrawer">
                    Close
                </x-studeo::button>
            </div>

            <div class="flex-1 space-y-4 overflow-y-auto p-5">
                @if ($errorMessage !== null)
                    <x-studeo::alert data-content-structural-error variant="danger">
                        {{ $errorMessage }}
                    </x-studeo::alert>
                @endif

                @php
                    $canField = static fn (string $field): bool => $editableFields === null || in_array($field, $editableFields, true);
                @endphp

                @if ($canField('eyebrow'))
                    <x-studeo::input label="Eyebrow" data-content-structural-eyebrow wire:model="form.eyebrow" :value="$form['eyebrow'] ?? ''" />
                @endif
                @if ($canField('heading'))
                    <x-studeo::input label="Heading" data-content-structural-heading wire:model="form.heading" :value="$form['heading'] ?? ''" />
                @endif
                @if ($canField('subheading'))
                    <x-studeo::input label="Subheading" data-content-structural-subheading wire:model="form.subheading" :value="$form['subheading'] ?? ''" />
                @endif
                @if ($canField('icon'))
                    <x-studeo::input label="Icon" data-content-structural-icon wire:model="form.icon" :value="$form['icon'] ?? ''" />
                @endif

                @if ($targetType === 'article')
                    @if ($canField('layout'))
                        @if ($layoutOptions !== [])
                            <x-studeo::select label="Layout" data-content-structural-layout :options="$layoutOptions" :value="$form['layout'] ?? 'default'" wire:model="form.layout" :disabled="! $canChangeLayout" />
                        @else
                            <x-studeo::input label="Layout" data-content-structural-layout wire:model="form.layout" :value="$form['layout'] ?? 'default'" :disabled="! $canChangeLayout" />
                        @endif
                    @endif
                    @if ($canField('variant'))
                        @if ($variantOptions !== [])
                            <x-studeo::select label="Variant" data-content-structural-variant placeholder="Default variant" :options="$variantOptions" :value="$form['variant'] ?? ''" wire:model="form.variant" />
                        @else
                            <x-studeo::input label="Variant" data-content-structural-variant wire:model="form.variant" :value="$form['variant'] ?? ''" />
                        @endif
                    @endif
                @else
                    @if ($canField('variant'))
                        @if ($variantOptions !== [])
                            <x-studeo::select label="Variant" data-content-structural-variant placeholder="Default variant" :options="$variantOptions" :value="$form['variant'] ?? ''" wire:model="form.variant" :disabled="! $canChangeVariant" />
                        @else
                            <x-studeo::input label="Variant" data-content-structural-variant wire:model="form.variant" :value="$form['variant'] ?? ''" :disabled="! $canChangeVariant" />
                        @endif
                    @endif
                @endif

                @if ($canToggleVisibility)
                    <x-studeo::switch data-content-structural-visible label="Visible publicly" :checked="(bool) ($form['is_visible'] ?? true)" wire:model="form.is_visible" />
                @endif
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-(color:--studeo-color-border) px-5 py-3">
                <x-studeo::button size="sm" variant="secondary" wire:click="closeDrawer">
                    Cancel
                </x-studeo::button>
                <x-studeo::button data-content-structural-save size="sm" variant="primary" wire:click="save">
                    Save changes
                </x-studeo::button>
            </div>
        </aside>
    @endif
</div>
