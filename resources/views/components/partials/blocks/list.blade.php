@if ($resolvedBlock !== null && $list !== null)
    <div {{ ($attributes ?? new \Illuminate\View\ComponentAttributeBag)->merge(['data-content-block' => $resolvedBlock->key ?? (string) $resolvedBlock->id, 'data-content-block-type' => 'list', 'data-content-variant' => $variant]) }}>
        @if (filled($list->title))
            <h3 data-content-list-title>{{ $list->title }}</h3>
        @endif
        @if (filled($list->intro))
            <p data-content-list-intro>{{ $list->intro }}</p>
        @endif
        @if ($list->items !== [])
            @include('content-livewire::components.partials.list-items', ['items' => $list->items, 'variant' => $variant])
        @endif
        @if (filled($list->outro))
            <p data-content-list-outro>{{ $list->outro }}</p>
        @endif
    </div>
@endif
