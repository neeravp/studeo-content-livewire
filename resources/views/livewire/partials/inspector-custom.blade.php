@if ($customEditorView !== null && view()->exists($customEditorView))
    @include($customEditorView, ['blockId' => $blockId, 'blockType' => $blockType, 'form' => $form])
@else
    <div class="space-y-2">
        <x-studeo::badge variant="neutral">Read-only custom block: {{ $blockType }}</x-studeo::badge>
        <p class="text-xs text-(color:--studeo-color-text-muted)">
            No custom editor view is registered for this block type.
        </p>
    </div>
@endif
