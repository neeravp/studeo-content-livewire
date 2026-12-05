@php
    $doc = $tree['document'] ?? null;
    $sections = $tree['sections'] ?? [];
@endphp
<div data-content-canvas="{{ $documentId }}">
    @if ($doc !== null)
        @if ($errorMessage !== null && ! $preview)
            <div data-studeo-scope class="mb-4">
                <x-studeo::alert data-content-canvas-error variant="danger">
                    {{ $errorMessage }}
                </x-studeo::alert>
            </div>
        @endif

        @foreach ($sections as $sectionIndex => $section)
            @if (! $preview || ($section['is_visible'] ?? true))
                @include('content-livewire::livewire.partials.canvas-section', [
                    'section' => $section,
                    'sectionIndex' => $sectionIndex,
                    'sectionCount' => count($sections),
                    'documentId' => $documentId,
                    'preview' => $preview,
                    'shouldHideEmptyArticleControls' => $shouldHideEmptyArticleControls ?? false,
                    'shouldHideEmptySectionControls' => $shouldHideEmptySectionControls ?? false,
                ])
            @endif
        @endforeach

        @if (! $preview && ($doc['can_add_section'] ?? false))
            <div
                data-studeo-scope
                data-content-add-section-bar
                class="mt-4 flex flex-wrap items-center gap-3 rounded-(--studeo-radius-container) border border-dashed border-(color:--studeo-color-border-strong) p-4"
            >
                <x-studeo::button
                    data-content-add-section
                    size="sm"
                    variant="secondary"
                    wire:click="addSection"
                >
                    Add Section
                </x-studeo::button>
            </div>
        @endif
    @endif
</div>
