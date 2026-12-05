@props([
    'block' => null,
    'path' => null,
    'key' => null,
])
@php
    $context = app(\Studeo\ContentLivewire\Support\ContentRenderContext::class);
    $resolvedBlock = $context->resolveBlock($block, $path, $key);
    $cta = $resolvedBlock?->cta();
    $safeUrl = $cta === null ? null : \Studeo\ContentLivewire\Support\ContentMarkup::safeUrl($cta->url);
    $doc = $context->currentDocument()?->document();
    $sectionKey = $context->currentSection()?->key;
@endphp
@if ($resolvedBlock !== null && $cta !== null && $safeUrl !== null)
    @if ($context->isEditable() && $doc !== null)
        <livewire:content-livewire.block-live-frame
            :document-id="$doc->id"
            :block-id="$resolvedBlock->id"
            :section-key="$sectionKey"
            :preview="$context->isPreview()"
            :key="'block-frame-'.$resolvedBlock->id"
        />
    @else
        @include('content-livewire::components.partials.blocks.cta', ['resolvedBlock' => $resolvedBlock, 'cta' => $cta, 'safeUrl' => $safeUrl, 'attributes' => $attributes])
    @endif
@endif
