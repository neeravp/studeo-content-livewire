@if ($resolvedBlock !== null && $customView !== null && view()->exists($customView))
    <div {{ ($attributes ?? new \Illuminate\View\ComponentAttributeBag)->merge(['data-content-block' => $resolvedBlock->key ?? (string) $resolvedBlock->id, 'data-content-block-type' => $resolvedBlock->type]) }}>
        @include($customView, ['block' => $resolvedBlock, 'payload' => $resolvedBlock->payload])
    </div>
@endif
