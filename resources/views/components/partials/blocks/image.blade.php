@if ($resolvedBlock !== null && $image !== null && $media !== null && $mediaUrl !== null)
    @php
        $focalStyle = \Studeo\ContentLivewire\Support\ContentMarkup::focalStyle($image->focalX, $image->focalY);
        $safeLink = \Studeo\ContentLivewire\Support\ContentMarkup::safeUrl($image->linkUrl);
        $lightboxId = \Studeo\ContentLivewire\Support\ContentMarkup::lightboxId($resolvedBlock);
        $attrs = array_filter([
            'data-content-block' => $resolvedBlock->key ?? (string) $resolvedBlock->id,
            'data-content-block-type' => 'image',
            'data-content-frame' => $image->frame,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    @endphp
    <figure {{ ($attributes ?? new \Illuminate\View\ComponentAttributeBag)->merge($attrs) }}>
        @if ($image->lightbox)
            <a href="{{ $mediaUrl }}" data-content-lightbox-open="{{ $lightboxId }}" aria-haspopup="dialog">
                <img
                    src="{{ $mediaUrl }}"
                    alt="{{ $image->altText }}"
                    @if (filled($media->srcset)) srcset="{{ $media->srcset }}" @endif
                    @if ($media->width !== null) width="{{ $media->width }}" @endif
                    @if ($media->height !== null) height="{{ $media->height }}" @endif
                    @if (filled($image->title)) title="{{ $image->title }}" @endif
                    @if ($focalStyle !== null) style="{{ $focalStyle }}" @endif
                    loading="lazy"
                >
            </a>
        @elseif ($safeLink !== null)
            <a href="{{ $safeLink }}">
                <img
                    src="{{ $mediaUrl }}"
                    alt="{{ $image->altText }}"
                    @if (filled($media->srcset)) srcset="{{ $media->srcset }}" @endif
                    @if ($media->width !== null) width="{{ $media->width }}" @endif
                    @if ($media->height !== null) height="{{ $media->height }}" @endif
                    @if (filled($image->title)) title="{{ $image->title }}" @endif
                    @if ($focalStyle !== null) style="{{ $focalStyle }}" @endif
                    loading="lazy"
                >
            </a>
        @else
            <img
                src="{{ $mediaUrl }}"
                alt="{{ $image->altText }}"
                @if (filled($media->srcset)) srcset="{{ $media->srcset }}" @endif
                @if ($media->width !== null) width="{{ $media->width }}" @endif
                @if ($media->height !== null) height="{{ $media->height }}" @endif
                @if (filled($image->title)) title="{{ $image->title }}" @endif
                @if ($focalStyle !== null) style="{{ $focalStyle }}" @endif
                loading="lazy"
            >
        @endif

        @if (filled($image->caption))
            <figcaption>{{ $image->caption }}</figcaption>
        @endif

        @if ($image->lightbox)
            <dialog id="{{ $lightboxId }}" data-content-lightbox aria-label="{{ $image->altText !== '' ? $image->altText : ($image->title ?? 'Image preview') }}">
                <div data-content-lightbox-body>
                    <button type="button" data-content-lightbox-close aria-label="Close">&times;</button>
                    <img
                        src="{{ $mediaUrl }}"
                        alt="{{ $image->altText }}"
                        @if ($media->width !== null) width="{{ $media->width }}" @endif
                        @if ($media->height !== null) height="{{ $media->height }}" @endif
                    >
                    @if (filled($image->caption))
                        <p>{{ $image->caption }}</p>
                    @endif
                </div>
            </dialog>
        @endif
    </figure>
@endif
