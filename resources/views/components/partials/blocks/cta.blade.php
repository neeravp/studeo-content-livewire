@if ($resolvedBlock !== null && $cta !== null && $safeUrl !== null)
    @php
        $isBlank = $cta->target === \Studeo\Content\Enums\CtaTarget::Blank;
        $attrs = array_filter([
            'data-content-block' => $resolvedBlock->key ?? (string) $resolvedBlock->id,
            'data-content-block-type' => 'cta',
            'data-content-variant' => $cta->variant,
            'data-content-icon' => $cta->icon,
            'target' => $cta->target?->value,
            'rel' => $isBlank ? 'noopener noreferrer' : null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    @endphp
    <a href="{{ $safeUrl }}" {{ ($attributes ?? new \Illuminate\View\ComponentAttributeBag)->merge($attrs) }}>{{ $cta->label }}</a>
@endif
