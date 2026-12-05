@props([
    'block' => null,
    'path' => null,
    'key' => null,
])
@php
    $context = app(\Studeo\ContentLivewire\Support\ContentRenderContext::class);
    $resolvedBlock = $context->resolveBlock($block, $path, $key);
    $text = $resolvedBlock?->text();
    $doc = $context->currentDocument()?->document();
    $sectionKey = $context->currentSection()?->key;
@endphp
@if ($resolvedBlock !== null && $text !== null)
    @if ($context->isEditable() && $doc !== null)
        <livewire:content-livewire.inline-text-editor
            :document-id="$doc->id"
            :block-id="$resolvedBlock->id"
            :section-key="$sectionKey"
            :preview="$context->isPreview()"
            :key="'inline-text-'.$resolvedBlock->id"
        />
    @else
        <div {{ $attributes->merge(['data-content-block' => $resolvedBlock->key ?? (string) $resolvedBlock->id, 'data-content-block-type' => 'text']) }}>
            @if (filled($text->title))
                <h3 data-content-text-title>{{ $text->title }}</h3>
            @endif
            @if ($text->format === \Studeo\Content\Enums\TextFormat::Plain)
                <p data-content-text-body>{{ $text->content }}</p>
            @else
                <div data-content-text-body>{!! $text->renderedHtml !!}</div>
            @endif
        </div>
    @endif
@endif
