@php
    $rows = is_array($form['params_rows'] ?? null) ? $form['params_rows'] : [];
@endphp
<div class="space-y-4">
    @if (! $embedsEnabled)
        <x-studeo::alert variant="warning">Embeds are disabled in configuration.</x-studeo::alert>
    @endif

    <x-studeo::input wire:model="form.provider" data-content-embed-provider-input label="Provider" :value="$form['provider'] ?? ''" />
    <x-studeo::input wire:model="form.reference" label="Reference" :value="$form['reference'] ?? ''" />

    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-sm font-medium">Parameters</span>
            <x-studeo::button size="sm" variant="secondary" wire:click="addEmbedParam">Add param</x-studeo::button>
        </div>

        @foreach ($rows as $index => $row)
            <div wire:key="embed-param-{{ $index }}" class="grid grid-cols-[1fr_1fr_auto] items-end gap-2">
                <x-studeo::input wire:model="form.params_rows.{{ $index }}.key" label="Key" :value="$row['key'] ?? ''" />
                <x-studeo::input wire:model="form.params_rows.{{ $index }}.value" label="Value" :value="$row['value'] ?? ''" />
                <x-studeo::button size="sm" variant="ghost" wire:click="removeEmbedParam({{ $index }})">Remove</x-studeo::button>
            </div>
        @endforeach
    </div>
</div>
