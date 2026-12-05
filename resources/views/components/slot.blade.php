@props([
    'name' => 'default',
    'articlePath' => null,
    'path' => null,
    'article' => null,
])
@php
    $context = app(\Studeo\ContentLivewire\Support\ContentRenderContext::class);
    $slotName = (string) $name;
    $blocks = $context->resolveSlotBlocks($slotName, $articlePath ?? $path, $article);
    $doc = $context->currentDocument()?->document();
    $targetArticle = $article ?? $context->resolveArticle(null, $articlePath ?? $path);
@endphp
@if ($blocks !== [] || ($context->isEditable() && $targetArticle !== null))
    <div {{ $attributes->merge(['data-content-slot' => $slotName]) }}>
        @foreach ($blocks as $block)
            <x-content-livewire::block :block="$block" />
        @endforeach
        @if ($context->isEditable() && $doc !== null && $targetArticle !== null)
            <livewire:content-livewire.structural-action-bar
                :document-id="$doc->id"
                target-type="slot"
                :target-id="$targetArticle->id"
                :slot-name="$slotName"
                :preview="$context->isPreview()"
                :key="'slot-bar-'.$targetArticle->id.'-'.$slotName"
            />
        @endif
    </div>
@endif
