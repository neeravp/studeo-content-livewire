@if ($variant === 'numbered')
    <ol data-content-list-items="numbered">
        @foreach ($items as $item)
            @php($safeUrl = \Studeo\ContentLivewire\Support\ContentMarkup::safeUrl($item->url))
            <li data-content-list-item="{{ $item->id }}">
                @if ($safeUrl !== null && filled($item->label))
                    <a href="{{ $safeUrl }}">{{ $item->label }}</a>
                @elseif (filled($item->label))
                    <span>{{ $item->label }}</span>
                @endif
                @if (filled($item->body))
                    <p>{{ $item->body }}</p>
                @endif
                @if ($item->children !== [])
                    @include('content-livewire::components.partials.list-items', ['items' => $item->children, 'variant' => $variant])
                @endif
            </li>
        @endforeach
    </ol>
@elseif ($variant === 'key_value')
    <dl data-content-list-items="key_value">
        @foreach ($items as $item)
            @php($safeUrl = \Studeo\ContentLivewire\Support\ContentMarkup::safeUrl($item->url))
            <div data-content-list-item="{{ $item->id }}">
                @if (filled($item->label))
                    <dt>
                        @if ($safeUrl !== null)
                            <a href="{{ $safeUrl }}">{{ $item->label }}</a>
                        @else
                            {{ $item->label }}
                        @endif
                    </dt>
                @endif
                @if (filled($item->body) || $item->children !== [])
                    <dd>
                        @if (filled($item->body))
                            <p>{{ $item->body }}</p>
                        @endif
                        @if ($item->children !== [])
                            @include('content-livewire::components.partials.list-items', ['items' => $item->children, 'variant' => 'bullet'])
                        @endif
                    </dd>
                @endif
            </div>
        @endforeach
    </dl>
@elseif ($variant === 'accordion')
    <div data-content-list-items="accordion">
        @foreach ($items as $item)
            @php($safeUrl = \Studeo\ContentLivewire\Support\ContentMarkup::safeUrl($item->url))
            <details data-content-list-item="{{ $item->id }}">
                <summary>{{ $item->label ?? '' }}</summary>
                @if ($safeUrl !== null && filled($item->label))
                    <p><a href="{{ $safeUrl }}">{{ $item->label }}</a></p>
                @endif
                @if (filled($item->body))
                    <p>{{ $item->body }}</p>
                @endif
                @if ($item->children !== [])
                    @include('content-livewire::components.partials.list-items', ['items' => $item->children, 'variant' => 'bullet'])
                @endif
            </details>
        @endforeach
    </div>
@else
    <ul data-content-list-items="{{ $variant }}">
        @foreach ($items as $item)
            @php($safeUrl = \Studeo\ContentLivewire\Support\ContentMarkup::safeUrl($item->url))
            <li data-content-list-item="{{ $item->id }}">
                @if ($safeUrl !== null && filled($item->label))
                    <a href="{{ $safeUrl }}">{{ $item->label }}</a>
                @elseif (filled($item->label))
                    <span>{{ $item->label }}</span>
                @endif
                @if (filled($item->body))
                    <p>{{ $item->body }}</p>
                @endif
                @if ($item->children !== [])
                    @include('content-livewire::components.partials.list-items', ['items' => $item->children, 'variant' => $variant])
                @endif
            </li>
        @endforeach
    </ul>
@endif
