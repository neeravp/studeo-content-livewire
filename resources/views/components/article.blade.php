@if ($resolvedArticle !== null)
    @php
        $slotHtml = trim((string) $slot);
        $articleKey = $resolvedArticle->key ?? (string) $resolvedArticle->id;
        $doc = $contentContext->currentDocument()?->document();
        $attrs = array_filter([
            'data-content-article' => $articleKey,
            'data-content-layout' => $resolvedArticle->layout,
            'data-content-variant' => $resolvedArticle->variant,
            'data-content-hidden' => ($contentContext->isEditable() && ! $resolvedArticle->isVisible) ? 'true' : null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    @endphp
    <article {{ $attributes->merge($attrs) }}>
        @if ($contentContext->isEditable() && $doc !== null)
            <livewire:content-livewire.structural-action-bar
                :document-id="$doc->id"
                target-type="article"
                :target-id="$resolvedArticle->id"
                :preview="$contentContext->isPreview()"
                :hide-empty-article-controls="$contentContext->currentFrame()?->hideEmptyArticleControls ?? false"
                :key="'article-bar-'.$resolvedArticle->id"
            />
        @endif
        @if ($slotHtml !== '')
            {!! $slot !!}
        @else
            @if (filled($resolvedArticle->eyebrow) || filled($resolvedArticle->heading) || filled($resolvedArticle->subheading))
                <header data-content-article-header>
                    @if (filled($resolvedArticle->eyebrow))
                        <p data-content-eyebrow>{{ $resolvedArticle->eyebrow }}</p>
                    @endif
                    @if (filled($resolvedArticle->heading))
                        <h3 data-content-heading>{{ $resolvedArticle->heading }}</h3>
                    @endif
                    @if (filled($resolvedArticle->subheading))
                        <p data-content-subheading>{{ $resolvedArticle->subheading }}</p>
                    @endif
                </header>
            @endif
            @foreach ($resolvedArticle->slots() as $slotName)
                <x-content-livewire::slot :name="$slotName" />
            @endforeach
        @endif
    </article>
@endif
@php($contentContext->popArticle())
