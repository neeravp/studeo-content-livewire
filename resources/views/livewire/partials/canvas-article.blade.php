@php
    $articleKey = $article['key'] ?? (string) $article['id'];
    $isVisible = (bool) ($article['is_visible'] ?? true);
    $slots = $article['slots'] ?? [];
    $suppressEmptyArticle = ($shouldHideEmptyArticleControls ?? false) && ($article['is_empty_container'] ?? false);
    $hasAnyControl = ($article['can_edit'] ?? false)
        || ($article['can_toggle_visibility'] ?? false)
        || ($article['can_reorder'] ?? false)
        || ($article['can_delete_base'] ?? false);
    $showControls = ! $preview && ! $suppressEmptyArticle && (! $isVisible || $hasAnyControl);
@endphp
<article
    data-content-article="{{ $articleKey }}"
    data-content-layout="{{ $article['layout'] ?? 'default' }}"
    @if (filled($article['variant'] ?? null)) data-content-variant="{{ $article['variant'] }}" @endif
    @if (! $preview && ! $isVisible) data-content-hidden="true" @endif
    wire:key="canvas-article-{{ $article['id'] }}"
>
    @if ($showControls)
        <div
            data-studeo-scope
            data-content-article-controls
            class="studeo-content-structural-bar mb-2 flex flex-wrap items-center justify-between gap-2 rounded-(--studeo-radius-control) border px-3 py-1.5 text-xs"
        >
            <div class="flex flex-wrap items-center gap-2">
                <x-studeo::badge variant="neutral" size="sm">
                    Article: {{ $article['key'] ?? '#'.$article['id'] }}
                </x-studeo::badge>
                @if (! $isVisible)
                    <x-studeo::badge data-content-article-hidden-badge variant="warning" size="sm">
                        Hidden
                    </x-studeo::badge>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                @if ($article['can_edit'] ?? false)
                    <x-studeo::button
                        data-content-edit-article
                        size="sm"
                        variant="secondary"
                        wire:click="openArticleInspector({{ $article['id'] }})"
                    >
                        Edit Article
                    </x-studeo::button>
                @endif

                @if ($article['can_toggle_visibility'] ?? false)
                    <x-studeo::button
                        data-content-toggle-article-visibility
                        size="sm"
                        variant="ghost"
                        wire:click="toggleArticleVisibility({{ $article['id'] }}, {{ $isVisible ? 'false' : 'true' }})"
                    >
                        {{ $isVisible ? 'Hide' : 'Show' }}
                    </x-studeo::button>
                @endif

                @if ($article['can_reorder'] ?? false)
                    <x-studeo::button
                        data-content-article-move-up
                        size="sm"
                        variant="ghost"
                        :disabled="$articleIndex === 0"
                        wire:click="moveArticle({{ $article['id'] }}, 'up')"
                    >
                        Up
                    </x-studeo::button>
                    <x-studeo::button
                        data-content-article-move-down
                        size="sm"
                        variant="ghost"
                        :disabled="$articleIndex >= ($articleCount - 1)"
                        wire:click="moveArticle({{ $article['id'] }}, 'down')"
                    >
                        Down
                    </x-studeo::button>
                @endif

                @if ($article['can_delete_base'] ?? false)
                    @if ($confirmDeleteArticleId !== $article['id'])
                        <x-studeo::button
                            data-content-delete-article
                            size="sm"
                            variant="danger"
                            :disabled="! ($article['can_delete'] ?? false)"
                            wire:click="requestDeleteArticle({{ $article['id'] }})"
                        >
                            Delete
                        </x-studeo::button>
                    @else
                        <x-studeo::button
                            data-content-delete-article-confirm
                            size="sm"
                            variant="danger"
                            wire:click="confirmDeleteArticle({{ $article['id'] }})"
                        >
                            Confirm
                        </x-studeo::button>
                        <x-studeo::button
                            size="sm"
                            variant="ghost"
                            wire:click="cancelDeleteArticle"
                        >
                            Cancel
                        </x-studeo::button>
                    @endif
                @endif
            </div>
        </div>
    @endif

    @if (filled($article['eyebrow'] ?? null) || filled($article['heading'] ?? null) || filled($article['subheading'] ?? null))
        <header data-content-article-header>
            @if (filled($article['eyebrow'] ?? null))
                <p data-content-eyebrow>{{ $article['eyebrow'] }}</p>
            @endif
            @if (filled($article['heading'] ?? null))
                <h3 data-content-heading>{{ $article['heading'] }}</h3>
            @endif
            @if (filled($article['subheading'] ?? null))
                <p data-content-subheading>{{ $article['subheading'] }}</p>
            @endif
        </header>
    @endif

    @foreach ($slots as $slotName => $slotBlocks)
        @include('content-livewire::livewire.partials.canvas-slot', [
            'section' => $section,
            'article' => $article,
            'slotName' => $slotName,
            'slotBlocks' => $slotBlocks,
            'documentId' => $documentId,
            'preview' => $preview,
        ])
    @endforeach
</article>
