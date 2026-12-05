@php
    $variantOptions = is_array($presets['list_variants'] ?? null) && $presets['list_variants'] !== []
        ? $presets['list_variants']
        : ['bullet', 'numbered', 'key_value', 'accordion', 'cards'];
    $canField = static fn (string $field): bool => ($editableFields ?? null) === null || in_array($field, $editableFields, true);
    $canItemField = static fn (string $field): bool => ($listItemEditableFields ?? null) === null || in_array($field, $listItemEditableFields, true);
    $hasBlockFields = $canField('title') || $canField('intro') || $canField('variant') || $canField('outro');
@endphp
<div class="space-y-4">
    @if ($canField('title'))
        <x-studeo::input
            wire:model="form.title"
            label="Title"
            :value="$form['title'] ?? ''"
        />
    @endif
    @if ($canField('intro'))
        <x-studeo::textarea
            wire:model="form.intro"
            label="Intro"
            rows="2"
        >{{ $form['intro'] ?? '' }}</x-studeo::textarea>
    @endif
    @if ($canField('variant'))
        <x-studeo::select
            wire:model="form.variant"
            label="Variant"
            :options="$variantOptions"
            :value="$form['variant'] ?? 'bullet'"
        />
    @endif
    @if ($canField('outro'))
        <x-studeo::textarea
            wire:model="form.outro"
            label="Outro"
            rows="2"
        >{{ $form['outro'] ?? '' }}</x-studeo::textarea>
    @endif

    <div @class(['space-y-3', 'border-t border-(color:--studeo-color-border) pt-3' => $hasBlockFields])>
        <div class="flex items-center justify-between">
            <h4 class="text-sm font-semibold">List items</h4>
            <span class="text-xs text-(color:--studeo-color-text-muted)">Max depth: {{ $listMaxDepth }}</span>
        </div>

        <div class="space-y-2">
            @foreach ($listItems as $node)
                <div
                    wire:key="list-item-row-{{ $node['id'] }}"
                    data-content-list-row="{{ $node['id'] }}"
                    class="rounded-(--studeo-radius-control) border border-(color:--studeo-color-border) p-2.5"
                    style="margin-left: {{ ((int) $node['depth']) * 14 }}px"
                >
                    @if ($editingListItemId !== $node['id'])
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ filled($node['label']) ? $node['label'] : (filled($node['body']) ? $node['body'] : 'Item #'.$node['id']) }}
                                </p>
                                @if (filled($node['body']) && filled($node['label']))
                                    <p class="truncate text-xs text-(color:--studeo-color-text-muted)">{{ $node['body'] }}</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-1">
                                <x-studeo::button data-content-list-up="{{ $node['id'] }}" size="sm" variant="ghost" :disabled="! $node['can_move_up']" wire:click="mutateListItem('move-up', {{ $node['id'] }})">Up</x-studeo::button>
                                <x-studeo::button data-content-list-down="{{ $node['id'] }}" size="sm" variant="ghost" :disabled="! $node['can_move_down']" wire:click="mutateListItem('move-down', {{ $node['id'] }})">Down</x-studeo::button>
                                <x-studeo::button data-content-list-indent="{{ $node['id'] }}" size="sm" variant="ghost" :disabled="! $node['can_indent']" wire:click="mutateListItem('indent', {{ $node['id'] }})">Indent</x-studeo::button>
                                <x-studeo::button data-content-list-outdent="{{ $node['id'] }}" size="sm" variant="ghost" :disabled="! $node['can_outdent']" wire:click="mutateListItem('outdent', {{ $node['id'] }})">Outdent</x-studeo::button>
                                @if (($listItemEditableFields ?? null) === null || $listItemEditableFields !== [])
                                    <x-studeo::button data-content-list-edit="{{ $node['id'] }}" size="sm" variant="secondary" wire:click="startEditListItem({{ $node['id'] }})">Edit</x-studeo::button>
                                @endif
                                <x-studeo::button data-content-list-delete="{{ $node['id'] }}" size="sm" variant="danger" wire:click="mutateListItem('delete', {{ $node['id'] }})">Delete</x-studeo::button>
                            </div>
                        </div>
                    @else
                        <div class="space-y-2">
                            @if ($canItemField('label'))
                                <x-studeo::input wire:model="editListItem.label" label="Label" :value="$editListItem['label']" />
                            @endif
                            @if ($canItemField('body'))
                                <x-studeo::input wire:model="editListItem.body" label="Body" :value="$editListItem['body']" />
                            @endif
                            @if ($canItemField('url'))
                                <x-studeo::input wire:model="editListItem.url" label="URL" :value="$editListItem['url']" />
                            @endif
                            @if ($canItemField('icon'))
                                <x-studeo::input wire:model="editListItem.icon" label="Icon" :value="$editListItem['icon']" />
                            @endif
                            <div class="flex items-center gap-2">
                                <x-studeo::button size="sm" variant="primary" wire:click="saveEditListItem">Save item</x-studeo::button>
                                <x-studeo::button size="sm" variant="secondary" wire:click="cancelEditListItem">Cancel</x-studeo::button>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if (($listItemEditableFields ?? null) === null || $listItemEditableFields !== [])
            <div class="space-y-2 rounded-(--studeo-radius-control) border border-dashed border-(color:--studeo-color-border-strong) p-3">
                @if ($canItemField('label'))
                    <x-studeo::input wire:model="newListItem.label" data-content-list-new-label label="New item label" :value="$newListItem['label']" />
                @endif
                @if ($canItemField('body'))
                    <x-studeo::input wire:model="newListItem.body" data-content-list-new-body label="New item body" :value="$newListItem['body']" />
                @endif
                @if ($canItemField('url'))
                    <x-studeo::input wire:model="newListItem.url" data-content-list-new-url label="New item URL" :value="$newListItem['url']" />
                @endif
                @if ($listItemEditableFields !== null && in_array('icon', $listItemEditableFields, true))
                    <x-studeo::input wire:model="newListItem.icon" data-content-list-new-icon label="New item icon" :value="$newListItem['icon']" />
                @endif
                <x-studeo::button data-content-list-add size="sm" variant="primary" wire:click="addListItem">Add item</x-studeo::button>
            </div>
        @endif
    </div>
</div>
