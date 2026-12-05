@php
    $layout = config('content-livewire.layout', 'content-livewire::layouts.gallery');
@endphp
@component($layout, ['title' => 'Interactive Editor Showcase — Content Livewire Gallery'])
<div class="mx-auto max-w-5xl space-y-6 px-4 py-8">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-(color:--studeo-color-border) pb-4">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide">Interactive Editor Showcase ({{ $slug }})</p>
            <h1 class="text-2xl font-bold">Dual-Mode Editorial Workspace</h1>
        </div>
        <a href="{{ route('content-livewire-gallery.index') }}" class="text-sm font-medium underline">All showcases</a>
    </div>

    <x-content::document :view="$documentView" :editable="true" class="space-y-8" />
</div>
@endcomponent
