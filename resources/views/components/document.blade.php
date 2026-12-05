@if ($documentView !== null)
    @php
        $doc = $documentView->document();
        $slotHtml = trim((string) $slot);
        $sections = ($canEdit && $isDraft && ! $preview) ? $documentView->sections() : $documentView->visibleSections();
    @endphp
    <div {{ $attributes->merge(['data-content-document' => $doc->blueprintKey ?? 'freeform']) }}>
        @if ($canEdit)
            <livewire:content-livewire.draft-toolbar
                :documentable-type="$doc->documentableType"
                :documentable-id="$doc->documentableId"
                :blueprint-key="$doc->blueprintKey"
                :has-draft="$hasDraft"
                :has-published="$hasPublished"
                :version="$doc->version"
                :preview="$preview"
                :reload-on-draft-change="true"
                :key="'draft-toolbar-'.$doc->id"
            />
        @endif

        @if ($slotHtml !== '')
            {!! $slot !!}
        @elseif ($canEdit && $isDraft)
            <livewire:content-livewire.document-canvas
                :document-id="$doc->id"
                :preview="$preview"
                :hide-empty-article-controls="$hideEmptyArticleControls"
                :hide-empty-section-controls="$hideEmptySectionControls"
                :key="'document-canvas-'.$doc->id"
            />
        @else
            @foreach ($sections as $section)
                <x-content-livewire::section :section="$section" />
            @endforeach
        @endif

        @if ($canEdit && $isDraft && ! $preview)
            <livewire:content-livewire.block-inspector-drawer
                :document-id="$doc->id"
                :key="'inspector-drawer-'.$doc->id"
            />
            <livewire:content-livewire.structural-inspector-drawer
                :document-id="$doc->id"
                :key="'structural-drawer-'.$doc->id"
            />
        @endif
    </div>
@endif
@if ($pushed)
    @php($contentContext->popDocument())
@endif
