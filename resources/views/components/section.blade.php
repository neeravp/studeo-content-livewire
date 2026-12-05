@if ($resolvedSection !== null)
    @php
        $slotHtml = trim((string) $slot);
        $sectionKey = $resolvedSection->key ?? (string) $resolvedSection->id;
        $sectionId = $resolvedSection->key ?? 'section-'.$resolvedSection->id;
        $articles = $contentContext->isEditable() ? $resolvedSection->articles : $resolvedSection->visibleArticles();
        $doc = $contentContext->currentDocument()?->document();
        $attrs = array_filter([
            'id' => $sectionId,
            'data-content-section' => $sectionKey,
            'data-content-variant' => $resolvedSection->variant,
            'data-content-hidden' => ($contentContext->isEditable() && ! $resolvedSection->isVisible) ? 'true' : null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    @endphp
    <section {{ $attributes->merge($attrs) }}>
        @if ($contentContext->isEditable() && $doc !== null)
            <livewire:content-livewire.structural-action-bar
                :document-id="$doc->id"
                target-type="section"
                :target-id="$resolvedSection->id"
                :preview="$contentContext->isPreview()"
                :hide-empty-section-controls="$contentContext->currentFrame()?->hideEmptySectionControls ?? false"
                :key="'section-bar-'.$resolvedSection->id"
            />
        @endif
        @if ($slotHtml !== '')
            {!! $slot !!}
        @else
            @if (filled($resolvedSection->eyebrow) || filled($resolvedSection->heading) || filled($resolvedSection->subheading))
                <header data-content-section-header>
                    @if (filled($resolvedSection->eyebrow))
                        <p data-content-eyebrow>{{ $resolvedSection->eyebrow }}</p>
                    @endif
                    @if (filled($resolvedSection->heading))
                        <h2 data-content-heading>{{ $resolvedSection->heading }}</h2>
                    @endif
                    @if (filled($resolvedSection->subheading))
                        <p data-content-subheading>{{ $resolvedSection->subheading }}</p>
                    @endif
                </header>
            @endif
            @foreach ($articles as $article)
                <x-content-livewire::article :article="$article" />
            @endforeach
        @endif
    </section>
@endif
@php($contentContext->popSection())
