@props([
    'block' => null,
    'path' => null,
    'key' => null,
])
@php
    $context = app(\Studeo\ContentLivewire\Support\ContentRenderContext::class);
    $resolvedBlock = $context->resolveBlock($block, $path, $key);
    $image = $resolvedBlock?->image();
    $media = $image?->media;
    $mediaUrl = $media === null ? null : \Studeo\ContentLivewire\Support\ContentMarkup::safeUrl($media->url);
    $doc = $context->currentDocument()?->document();
    $sectionKey = $context->currentSection()?->key;
@endphp
@if ($resolvedBlock !== null && $image !== null)
    @if ($context->isEditable() && $doc !== null)
        <livewire:content-livewire.block-live-frame
            :document-id="$doc->id"
            :block-id="$resolvedBlock->id"
            :section-key="$sectionKey"
            :preview="$context->isPreview()"
            :key="'block-frame-'.$resolvedBlock->id"
        />
    @elseif ($media !== null && $mediaUrl !== null)
        @include('content-livewire::components.partials.blocks.image', ['resolvedBlock' => $resolvedBlock, 'image' => $image, 'media' => $media, 'mediaUrl' => $mediaUrl, 'attributes' => $attributes])
    @endif
@endif
