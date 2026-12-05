@php
    $code = is_array($payload) ? (string) ($payload['code'] ?? '') : '';
    $tier = is_array($payload) ? (string) ($payload['tier'] ?? '') : '';
@endphp
<span data-resource-badge="{{ $code }}" class="inline-flex items-center gap-1 rounded border border-(color:--studeo-color-border) px-2 py-0.5 text-xs font-semibold">
    <span>{{ $code }}</span>
    @if ($tier !== '')
        <span>{{ $tier }}</span>
    @endif
</span>
