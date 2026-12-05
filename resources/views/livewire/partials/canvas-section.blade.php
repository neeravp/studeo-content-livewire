@php
    $sectionKey = $section['key'] ?? (string) $section['id'];
    $sectionIdAttr = $section['key'] ?? 'section-'.$section['id'];
    $isVisible = (bool) ($section['is_visible'] ?? true);
    $articles = $section['articles'] ?? [];
    $suppressEmptySection = ($shouldHideEmptySectionControls ?? false) && ($section['is_empty_container'] ?? false);
    $hasAnyControl = ($section['can_edit'] ?? false)
        || ($section['can_toggle_visibility'] ?? false)
        || ($section['can_reorder'] ?? false)
        || ($section['can_delete'] ?? false)
        || ($section['is_repeatable'] ?? false)
        || ($section['can_add_article'] ?? false);
    $showControls = ! $preview && ! $suppressEmptySection && (! $isVisible || $hasAnyControl);
@endphp
<section
    id="{{ $sectionIdAttr }}"
    data-content-section="{{ $sectionKey }}"
    @if (filled($section['variant'] ?? null)) data-content-variant="{{ $section['variant'] }}" @endif
    @if (! $preview && ! $isVisible) data-content-hidden="true" @endif
    wire:key="canvas-section-{{ $section['id'] }}"
>
    @if ($showControls)
        <div
            data-studeo-scope
            data-content-section-controls
            class="studeo-content-structural-bar mb-3 flex flex-wrap items-center justify-between gap-2 rounded-(--studeo-radius-control) border px-3 py-2 text-xs"
        >
            <div class="flex flex-wrap items-center gap-2">
                <x-studeo::badge variant="neutral" size="sm">
                    Section: {{ $section['key'] ?? '#'.$section['id'] }}
                </x-studeo::badge>
                @if (! $isVisible)
                    <x-studeo::badge data-content-section-hidden-badge variant="warning" size="sm">
                        Hidden
                    </x-studeo::badge>
                @endif
                @if ($section['is_repeatable'] ?? false)
                    <x-studeo::badge data-content-repeatable-bounds variant="accent" size="sm">
                        {{ $section['article_count'] }} / {{ $section['max_articles'] ?? '∞' }}
                    </x-studeo::badge>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                @if ($section['can_edit'] ?? false)
                    <x-studeo::button
                        data-content-edit-section
                        size="sm"
                        variant="secondary"
                        wire:click="openSectionInspector({{ $section['id'] }})"
                    >
                        Edit Section
                    </x-studeo::button>
                @endif

                @if ($section['can_toggle_visibility'] ?? false)
                    <x-studeo::button
                        data-content-toggle-section-visibility
                        size="sm"
                        variant="ghost"
                        wire:click="toggleSectionVisibility({{ $section['id'] }}, {{ $isVisible ? 'false' : 'true' }})"
                    >
                        {{ $isVisible ? 'Hide' : 'Show' }}
                    </x-studeo::button>
                @endif

                @if ($section['can_reorder'] ?? false)
                    <x-studeo::button
                        data-content-section-move-up
                        size="sm"
                        variant="ghost"
                        :disabled="$sectionIndex === 0"
                        wire:click="moveSection({{ $section['id'] }}, 'up')"
                    >
                        Up
                    </x-studeo::button>
                    <x-studeo::button
                        data-content-section-move-down
                        size="sm"
                        variant="ghost"
                        :disabled="$sectionIndex >= ($sectionCount - 1)"
                        wire:click="moveSection({{ $section['id'] }}, 'down')"
                    >
                        Down
                    </x-studeo::button>
                @endif

                @if ($section['can_stamp_base'] ?? false)
                    <x-studeo::button
                        data-content-stamp-article
                        size="sm"
                        variant="primary"
                        :disabled="! ($section['can_stamp'] ?? false)"
                        wire:click="stampArticle({{ $section['id'] }})"
                    >
                        Add Item
                    </x-studeo::button>
                @elseif ($section['can_add_article'] ?? false)
                    <x-studeo::button
                        data-content-add-article
                        size="sm"
                        variant="primary"
                        wire:click="addArticle({{ $section['id'] }}, {{ count($articles) + 1 }})"
                    >
                        Add Article
                    </x-studeo::button>
                @endif

                @if ($section['can_delete'] ?? false)
                    @if ($confirmDeleteSectionId !== $section['id'])
                        <x-studeo::button
                            data-content-delete-section
                            size="sm"
                            variant="danger"
                            wire:click="requestDeleteSection({{ $section['id'] }})"
                        >
                            Delete
                        </x-studeo::button>
                    @else
                        <x-studeo::button
                            data-content-delete-section-confirm
                            size="sm"
                            variant="danger"
                            wire:click="confirmDeleteSection({{ $section['id'] }})"
                        >
                            Confirm
                        </x-studeo::button>
                        <x-studeo::button
                            size="sm"
                            variant="ghost"
                            wire:click="cancelDeleteSection"
                        >
                            Cancel
                        </x-studeo::button>
                    @endif
                @endif
            </div>
        </div>
    @endif

    @if (filled($section['eyebrow'] ?? null) || filled($section['heading'] ?? null) || filled($section['subheading'] ?? null))
        <header data-content-section-header>
            @if (filled($section['eyebrow'] ?? null))
                <p data-content-eyebrow>{{ $section['eyebrow'] }}</p>
            @endif
            @if (filled($section['heading'] ?? null))
                <h2 data-content-heading>{{ $section['heading'] }}</h2>
            @endif
            @if (filled($section['subheading'] ?? null))
                <p data-content-subheading>{{ $section['subheading'] }}</p>
            @endif
        </header>
    @endif

    @foreach ($articles as $articleIndex => $article)
        @if (! $preview || ($article['is_visible'] ?? true))
            @include('content-livewire::livewire.partials.canvas-article', [
                'section' => $section,
                'article' => $article,
                'articleIndex' => $articleIndex,
                'articleCount' => count($articles),
                'documentId' => $documentId,
                'preview' => $preview,
                'shouldHideEmptyArticleControls' => $shouldHideEmptyArticleControls ?? false,
            ])
        @endif
    @endforeach
</section>
