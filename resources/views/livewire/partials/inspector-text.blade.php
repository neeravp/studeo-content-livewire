@php
    $canField = static fn (string $field): bool => ($editableFields ?? null) === null || in_array($field, $editableFields, true);
@endphp
<div class="space-y-4">
    @if ($canField('title'))
        <x-studeo::input
            wire:model="form.title"
            label="Title"
            :value="$form['title'] ?? ''"
        />
    @endif

    @if ($canField('format'))
        <x-studeo::select
            wire:model="form.format"
            label="Format"
            :options="['plain', 'markdown', 'html']"
            :value="$form['format'] ?? 'plain'"
        />
    @endif

    @if ($canField('content'))
        <x-studeo::textarea
            wire:model="form.content"
            label="Content"
            rows="6"
        >{{ $form['content'] ?? '' }}</x-studeo::textarea>
    @endif
</div>
