@props([
    'block' => null,
    'path' => null,
    'key' => null,
])
@php
    $context = app(\Studeo\ContentLivewire\Support\ContentRenderContext::class);
    $resolvedBlock = $context->resolveBlock($block, $path, $key);
    $embed = $resolvedBlock?->embed();
    $viewName = $embed === null ? null : app(\Studeo\ContentLivewire\Support\EmbedViewRegistry::class)->resolveView($embed->provider);
    $doc = $context->currentDocument()?->document();
    $sectionKey = $context->currentSection()?->key;
@endphp
@if ($resolvedBlock !== null && $embed !== null)
    @if ($context->isEditable() && $doc !== null)
        <livewire:content-livewire.block-live-frame
            :document-id="$doc->id"
            :block-id="$resolvedBlock->id"
            :section-key="$sectionKey"
            :preview="$context->isPreview()"
            :key="'block-frame-'.$resolvedBlock->id"
        />
    @elseif ($viewName !== null && view()->exists($viewName))
        @include('content-livewire::components.partials.blocks.embed', ['resolvedBlock' => $resolvedBlock, 'embed' => $embed, 'viewName' => $viewName, 'attributes' => $attributes])
    @endif
@endif
