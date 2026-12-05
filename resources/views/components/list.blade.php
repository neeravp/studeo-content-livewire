@props([
    'block' => null,
    'path' => null,
    'key' => null,
])
@php
    $context = app(\Studeo\ContentLivewire\Support\ContentRenderContext::class);
    $resolvedBlock = $context->resolveBlock($block, $path, $key);
    $list = $resolvedBlock?->list();
    $variant = $list === null ? 'bullet' : \Studeo\ContentLivewire\Support\ContentMarkup::listVariant($list->variant);
    $doc = $context->currentDocument()?->document();
    $sectionKey = $context->currentSection()?->key;
@endphp
@if ($resolvedBlock !== null && $list !== null)
    @if ($context->isEditable() && $doc !== null)
        <livewire:content-livewire.block-live-frame
            :document-id="$doc->id"
            :block-id="$resolvedBlock->id"
            :section-key="$sectionKey"
            :preview="$context->isPreview()"
            :key="'block-frame-'.$resolvedBlock->id"
        />
    @else
        @include('content-livewire::components.partials.blocks.list', ['resolvedBlock' => $resolvedBlock, 'list' => $list, 'variant' => $variant, 'attributes' => $attributes])
    @endif
@endif
