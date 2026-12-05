<div>
    @if (! $preview)
        @if ($targetType === 'section' && $section !== null)
            @php
                $isSectionVisible = (bool) ($section['is_visible'] ?? true);
                $suppressEmptySection = ($shouldHideEmptySectionControls ?? false) && ($section['is_empty_container'] ?? false);
                $hasAnySectionControl = ($section['can_edit'] ?? false)
                    || ($section['can_toggle_visibility'] ?? false)
                    || ($section['can_reorder'] ?? false)
                    || ($section['can_delete'] ?? false)
                    || ($section['can_stamp_base'] ?? false)
                    || ($section['can_add_article'] ?? false);
            @endphp
            @if (! $suppressEmptySection && (! $isSectionVisible || $hasAnySectionControl))
                <div
                    data-studeo-scope
                    data-content-section-controls
                    class="studeo-content-structural-bar mb-3 flex flex-wrap items-center justify-between gap-2 rounded-(--studeo-radius-control) border px-3 py-2 text-xs"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <x-studeo::badge variant="neutral" size="sm">Section: {{ $section['key'] ?? '#'.$section['id'] }}</x-studeo::badge>
                        @if (! $isSectionVisible)
                            <x-studeo::badge data-content-section-hidden-badge variant="warning" size="sm">Hidden</x-studeo::badge>
                        @endif
                        @if ($section['is_repeatable'] ?? false)
                            <x-studeo::badge data-content-repeatable-bounds variant="accent" size="sm">
                                {{ $section['article_count'] }} / {{ $section['max_articles'] ?? '∞' }}
                            </x-studeo::badge>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($section['can_edit'] ?? false)
                            <x-studeo::button data-content-edit-section size="sm" variant="secondary" wire:click="openInspector">Edit Section</x-studeo::button>
                        @endif
                        @if ($section['can_toggle_visibility'] ?? false)
                            <x-studeo::button data-content-toggle-section-visibility size="sm" variant="ghost" wire:click="toggleVisibility">
                                {{ $isSectionVisible ? 'Hide' : 'Show' }}
                            </x-studeo::button>
                        @endif
                        @if ($section['can_stamp_base'] ?? false)
                            <x-studeo::button data-content-stamp-article size="sm" variant="primary" :disabled="! ($section['can_stamp'] ?? false)" wire:click="stampArticle">
                                Add Item
                            </x-studeo::button>
                        @elseif ($section['can_add_article'] ?? false)
                            <x-studeo::button data-content-add-article size="sm" variant="primary" wire:click="addArticle">Add Article</x-studeo::button>
                        @endif
                        @if ($section['can_delete'] ?? false)
                            @if (! $confirmDelete)
                                <x-studeo::button data-content-delete-section size="sm" variant="danger" wire:click="requestDelete">Delete</x-studeo::button>
                            @else
                                <x-studeo::button data-content-delete-section-confirm size="sm" variant="danger" wire:click="confirmDeleteTarget">Confirm</x-studeo::button>
                                <x-studeo::button size="sm" variant="ghost" wire:click="cancelDelete">Cancel</x-studeo::button>
                            @endif
                        @endif
                    </div>
                    @if ($errorMessage !== null)
                        <x-studeo::alert data-content-structural-error variant="danger" class="basis-full">{{ $errorMessage }}</x-studeo::alert>
                    @endif
                </div>
            @endif
        @elseif ($targetType === 'article' && $article !== null)
            @php
                $isArticleVisible = (bool) ($article['is_visible'] ?? true);
                $suppressEmptyArticle = ($shouldHideEmptyArticleControls ?? false) && ($article['is_empty_container'] ?? false);
                $hasAnyArticleControl = ($article['can_edit'] ?? false)
                    || ($article['can_toggle_visibility'] ?? false)
                    || ($article['can_reorder'] ?? false)
                    || ($article['can_delete_base'] ?? false);
            @endphp
            @if (! $suppressEmptyArticle && (! $isArticleVisible || $hasAnyArticleControl))
                <div
                    data-studeo-scope
                    data-content-article-controls
                    class="studeo-content-structural-bar mb-2 flex flex-wrap items-center justify-between gap-2 rounded-(--studeo-radius-control) border px-3 py-1.5 text-xs"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <x-studeo::badge variant="neutral" size="sm">Article: {{ $article['key'] ?? '#'.$article['id'] }}</x-studeo::badge>
                        @if (! $isArticleVisible)
                            <x-studeo::badge data-content-article-hidden-badge variant="warning" size="sm">Hidden</x-studeo::badge>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($article['can_edit'] ?? false)
                            <x-studeo::button data-content-edit-article size="sm" variant="secondary" wire:click="openInspector">Edit Article</x-studeo::button>
                        @endif
                        @if ($article['can_toggle_visibility'] ?? false)
                            <x-studeo::button data-content-toggle-article-visibility size="sm" variant="ghost" wire:click="toggleVisibility">
                                {{ $isArticleVisible ? 'Hide' : 'Show' }}
                            </x-studeo::button>
                        @endif
                        @if ($article['can_delete_base'] ?? false)
                            @if (! $confirmDelete)
                                <x-studeo::button data-content-delete-article size="sm" variant="danger" :disabled="! ($article['can_delete'] ?? false)" wire:click="requestDelete">Delete</x-studeo::button>
                            @else
                                <x-studeo::button data-content-delete-article-confirm size="sm" variant="danger" wire:click="confirmDeleteTarget">Confirm</x-studeo::button>
                                <x-studeo::button size="sm" variant="ghost" wire:click="cancelDelete">Cancel</x-studeo::button>
                            @endif
                        @endif
                    </div>
                    @if ($errorMessage !== null)
                        <x-studeo::alert data-content-structural-error variant="danger" class="basis-full">{{ $errorMessage }}</x-studeo::alert>
                    @endif
                </div>
            @endif
        @elseif ($targetType === 'slot' && $section !== null && $article !== null && ($article['can_add_block'] ?? false))
            @php
                $allowedTypes = $section['allowed_block_types'] ?? [];
                $fallbackType = $allowedTypes[0] ?? 'text';
                $selectedType = $newBlockType !== '' ? $newBlockType : $fallbackType;
            @endphp
            @if ($allowedTypes !== [])
                <div
                    data-studeo-scope
                    data-content-add-block-bar
                    class="mt-3 flex flex-wrap items-end gap-2 rounded-(--studeo-radius-control) border border-dashed border-(color:--studeo-color-border-strong) p-2.5"
                >
                    <x-studeo::select
                        data-content-add-block-type
                        size="sm"
                        label="Block type"
                        :options="$allowedTypes"
                        :value="$selectedType"
                        wire:model.live="newBlockType"
                    />
                    @if ($selectedType === 'embed')
                        <x-studeo::input
                            data-content-add-block-embed-provider
                            size="sm"
                            label="Embed provider"
                            wire:model="newEmbedProvider"
                        />
                    @endif
                    <x-studeo::button data-content-add-block size="sm" variant="secondary" wire:click="addBlock('{{ $fallbackType }}')">
                        Add Block
                    </x-studeo::button>
                    @if ($errorMessage !== null)
                        <x-studeo::alert data-content-structural-error variant="danger" class="basis-full">{{ $errorMessage }}</x-studeo::alert>
                    @endif
                </div>
            @endif
        @endif
    @endif
</div>
