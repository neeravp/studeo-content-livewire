@props([
    'block' => null,
    'path' => null,
    'key' => null,
])
@php
    $context = app(\Studeo\ContentLivewire\Support\ContentRenderContext::class);
    $resolvedBlock = $context->resolveBlock($block, $path, $key);
    $coreTypes = ['text', 'list', 'image', 'cta', 'embed'];
    $doc = $context->currentDocument()?->document();
    $sectionKey = $context->currentSection()?->key;
@endphp
@if ($resolvedBlock !== null)
    @if (in_array($resolvedBlock->type, $coreTypes, true))
        <x-dynamic-component :component="'content-livewire::'.$resolvedBlock->type" :block="$resolvedBlock" {{ $attributes }} />
    @elseif ($context->isEditable() && $doc !== null)
        <livewire:content-livewire.block-live-frame
            :document-id="$doc->id"
            :block-id="$resolvedBlock->id"
            :section-key="$sectionKey"
            :preview="$context->isPreview()"
            :key="'block-frame-'.$resolvedBlock->id"
        />
    @else
        @php
            $customView = app(\Studeo\ContentLivewire\Support\BlockRendererRegistry::class)->viewFor($resolvedBlock->type);
        @endphp
        @include('content-livewire::components.partials.blocks.custom', ['resolvedBlock' => $resolvedBlock, 'customView' => $customView, 'attributes' => $attributes])
    @endif
@endif
