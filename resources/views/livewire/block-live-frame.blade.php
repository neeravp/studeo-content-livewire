<div data-content-live-frame="{{ $blockId }}">
    @if ($resolvedBlock !== null)
        @if ($resolvedBlock->type === 'list')
            @php
                $list = $resolvedBlock->list();
                $variant = $list === null ? 'bullet' : \Studeo\ContentLivewire\Support\ContentMarkup::listVariant($list->variant);
            @endphp
            @include('content-livewire::components.partials.blocks.list', ['resolvedBlock' => $resolvedBlock, 'list' => $list, 'variant' => $variant])
            @if ($canEdit)
                <div data-studeo-scope class="mt-2">
                    <x-studeo::button data-content-inspect-trigger="{{ $blockId }}" size="sm" variant="secondary" wire:click="openInspector">
                        Edit list
                    </x-studeo::button>
                </div>
            @endif
        @elseif ($resolvedBlock->type === 'image')
            @php
                $image = $resolvedBlock->image();
                $media = $image?->media;
                $mediaUrl = $media === null ? null : \Studeo\ContentLivewire\Support\ContentMarkup::safeUrl($media->url);
            @endphp
            @if ($image !== null && $media !== null && $mediaUrl !== null)
                @include('content-livewire::components.partials.blocks.image', ['resolvedBlock' => $resolvedBlock, 'image' => $image, 'media' => $media, 'mediaUrl' => $mediaUrl])
                @if ($canEdit)
                    <div data-studeo-scope class="mt-2">
                        <x-studeo::button data-content-inspect-trigger="{{ $blockId }}" size="sm" variant="secondary" wire:click="openInspector">
                            Edit image
                        </x-studeo::button>
                    </div>
                @endif
            @elseif ($canEdit)
                <figure
                    data-content-block="{{ $resolvedBlock->key ?? (string) $resolvedBlock->id }}"
                    data-content-block-type="image"
                    data-content-image-placeholder
                    data-studeo-scope
                    class="studeo-content-image-placeholder flex flex-col items-center justify-center gap-2 rounded-(--studeo-radius-container) border border-dashed border-(color:--studeo-color-border-strong) p-6 text-center"
                >
                    <p class="text-sm text-(color:--studeo-color-text-muted)">
                        Empty image slot{{ filled($resolvedBlock->key) ? ' ('.$resolvedBlock->key.')' : '' }}
                    </p>
                    <x-studeo::button data-content-inspect-trigger="{{ $blockId }}" size="sm" variant="secondary" wire:click="openInspector">
                        Upload or select image
                    </x-studeo::button>
                </figure>
            @endif
        @elseif ($resolvedBlock->type === 'cta')
            @php
                $cta = $resolvedBlock->cta();
                $safeUrl = $cta === null ? null : \Studeo\ContentLivewire\Support\ContentMarkup::safeUrl($cta->url);
            @endphp
            @include('content-livewire::components.partials.blocks.cta', ['resolvedBlock' => $resolvedBlock, 'cta' => $cta, 'safeUrl' => $safeUrl])
            @if ($canEdit && $cta !== null && $safeUrl !== null)
                <span data-studeo-scope class="ml-2 inline-flex align-middle">
                    <x-studeo::button data-content-inspect-trigger="{{ $blockId }}" size="sm" variant="secondary" wire:click="openInspector">
                        Edit CTA
                    </x-studeo::button>
                </span>
            @endif
        @elseif ($resolvedBlock->type === 'embed')
            @php
                $embed = $resolvedBlock->embed();
                $viewName = $embed === null ? null : app(\Studeo\ContentLivewire\Support\EmbedViewRegistry::class)->resolveView($embed->provider);
            @endphp
            @if ($embed !== null && $viewName !== null && view()->exists($viewName))
                @include('content-livewire::components.partials.blocks.embed', ['resolvedBlock' => $resolvedBlock, 'embed' => $embed, 'viewName' => $viewName])
                @if ($canEdit)
                    <div data-studeo-scope class="mt-2">
                        <x-studeo::button data-content-inspect-trigger="{{ $blockId }}" size="sm" variant="secondary" wire:click="openInspector">
                            Edit embed
                        </x-studeo::button>
                    </div>
                @endif
            @elseif ($canEdit && $embed !== null)
                <div
                    data-content-block="{{ $resolvedBlock->key ?? (string) $resolvedBlock->id }}"
                    data-content-block-type="embed"
                    data-content-embed-placeholder
                    data-studeo-scope
                    class="flex items-center justify-between gap-2 rounded-(--studeo-radius-control) border border-dashed border-(color:--studeo-color-border-strong) p-3 text-sm"
                >
                    <span class="text-(color:--studeo-color-text-muted)">
                        Embed: {{ $embed->provider !== '' ? $embed->provider : 'unconfigured' }}
                    </span>
                    <x-studeo::button data-content-inspect-trigger="{{ $blockId }}" size="sm" variant="secondary" wire:click="openInspector">
                        Edit embed
                    </x-studeo::button>
                </div>
            @endif
        @else
            @php
                $customView = app(\Studeo\ContentLivewire\Support\BlockRendererRegistry::class)->viewFor($resolvedBlock->type);
            @endphp
            @include('content-livewire::components.partials.blocks.custom', ['resolvedBlock' => $resolvedBlock, 'customView' => $customView])
            @if ($canEdit)
                <div data-studeo-scope class="mt-2">
                    <x-studeo::button data-content-inspect-trigger="{{ $blockId }}" size="sm" variant="secondary" wire:click="openInspector">
                        Inspect {{ $resolvedBlock->type }}
                    </x-studeo::button>
                </div>
            @endif
        @endif
    @endif
</div>
