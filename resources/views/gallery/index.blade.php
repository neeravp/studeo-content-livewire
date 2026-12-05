@php
    $layout = config('content-livewire.layout', 'content-livewire::layouts.gallery');
@endphp
@component($layout, ['title' => __('content-livewire::content.gallery.title')])
<div class="mx-auto max-w-5xl space-y-6 px-4 py-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <x-studeo::heading :level="1" size="xl">{{ __('content-livewire::content.gallery.title') }}</x-studeo::heading>
            <x-studeo::text class="mt-1 text-sm">{{ __('content-livewire::content.gallery.subtitle') }}</x-studeo::text>
        </div>
        <div class="flex items-center gap-3">
            <span id="content-token-probe" data-content-token-probe class="studeo-content-token-probe inline-flex items-center border px-2.5 py-1 text-xs font-medium">Tokens Active</span>
            <x-studeo::badge variant="accent">Content Ready</x-studeo::badge>
            <x-studeo::button id="content-primary-probe" variant="primary" size="sm">UI Kit</x-studeo::button>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($showcases as $showcase)
            <x-studeo::card>
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <x-studeo::heading :level="2" size="md">{{ $showcase['title'] }}</x-studeo::heading>
                        <x-studeo::badge variant="neutral" size="sm">
                            {{ $showcase['blueprintKey'] ?? 'freeform' }}
                        </x-studeo::badge>
                    </div>
                    <x-studeo::text class="text-sm">{{ $showcase['summary'] }}</x-studeo::text>
                    <div>
                        <a
                            href="{{ route('content-livewire-gallery.showcase', ['archetype' => $showcase['slug']]) }}"
                            data-showcase-link="{{ $showcase['slug'] }}"
                            class="text-sm font-medium underline"
                        >
                            Open {{ $showcase['slug'] }} showcase
                        </a>
                    </div>
                </div>
            </x-studeo::card>
        @endforeach
    </div>

    <x-studeo::card>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <x-studeo::heading :level="2" size="md">Interactive Editor Workspaces</x-studeo::heading>
                <x-studeo::text class="text-sm">Dual-mode live editing, repeatable stamping, and freeform structural authoring.</x-studeo::text>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('content-livewire-gallery.editor', ['slug' => 'editorial']) }}" data-editor-link="editorial" class="text-sm font-medium underline">Editorial</a>
                <a href="{{ route('content-livewire-gallery.editor', ['slug' => 'repeatable']) }}" data-editor-link="repeatable" class="text-sm font-medium underline">Repeatable</a>
                <a href="{{ route('content-livewire-gallery.editor', ['slug' => 'freeform']) }}" data-editor-link="freeform" class="text-sm font-medium underline">Freeform</a>
            </div>
        </div>
    </x-studeo::card>

    <x-studeo::card>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-(color:--studeo-color-border)">
                        <th class="py-2 pr-4 font-semibold">Component</th>
                        <th class="py-2 pr-4 font-semibold">Tag</th>
                        <th class="py-2 pr-4 font-semibold">Group</th>
                        <th class="py-2 pr-4 font-semibold">Mode</th>
                        <th class="py-2 font-semibold">State</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr data-component="{{ $row['key'] }}" class="border-b border-(color:--studeo-color-border) odd:bg-(--content-surface) even:bg-(--content-surface-subtle)/60">
                            <td class="py-2 pr-4 font-(family-name:--studeo-font-family-mono)">{{ $row['key'] }}</td>
                            <td class="py-2 pr-4 font-(family-name:--studeo-font-family-mono)">{{ $row['tag'] }}</td>
                            <td class="py-2 pr-4">{{ $row['group'] }}</td>
                            <td class="py-2 pr-4">{{ $row['mode'] }}</td>
                            <td class="py-2">
                                <x-studeo::badge variant="neutral" size="sm">
                                    {{ $row['status'] }}
                                </x-studeo::badge>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-studeo::card>
</div>
@endcomponent
