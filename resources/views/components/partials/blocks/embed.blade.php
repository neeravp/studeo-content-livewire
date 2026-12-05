@if ($resolvedBlock !== null && $embed !== null && $viewName !== null && view()->exists($viewName))
    <div {{ ($attributes ?? new \Illuminate\View\ComponentAttributeBag)->merge(['data-content-block' => $resolvedBlock->key ?? (string) $resolvedBlock->id, 'data-content-block-type' => 'embed', 'data-content-embed-provider' => $embed->provider]) }}>
        @include($viewName, ['block' => $resolvedBlock, 'embed' => $embed, 'resolved' => $embed->resolved])
    </div>
@endif
