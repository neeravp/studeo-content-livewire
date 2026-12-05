@php
    $variantOptions = is_array($presets['cta_variants'] ?? null) ? $presets['cta_variants'] : [];
    $targets = [
        ['value' => '_self', 'label' => 'Same tab (_self)'],
        ['value' => '_blank', 'label' => 'New tab (_blank)'],
    ];
    $canField = static fn (string $field): bool => ($editableFields ?? null) === null || in_array($field, $editableFields, true);
@endphp
<div class="space-y-4">
    @if ($canField('label'))
        <x-studeo::input wire:model="form.label" label="Label" :value="$form['label'] ?? ''" />
    @endif
    @if ($canField('url'))
        <x-studeo::input wire:model="form.url" label="URL" :value="$form['url'] ?? '/'" />
    @endif
    @if ($canField('target'))
        <x-studeo::select wire:model="form.target" label="Target" :options="$targets" :value="$form['target'] ?? '_self'" />
    @endif
    @if ($canField('variant'))
        @if ($variantOptions !== [])
            <x-studeo::select wire:model="form.variant" label="Variant" placeholder="Default variant" :options="$variantOptions" :value="$form['variant'] ?? ''" />
        @else
            <x-studeo::input wire:model="form.variant" label="Variant" :value="$form['variant'] ?? ''" />
        @endif
    @endif
    @if ($canField('icon'))
        <x-studeo::input wire:model="form.icon" label="Icon" :value="$form['icon'] ?? ''" />
    @endif
</div>
