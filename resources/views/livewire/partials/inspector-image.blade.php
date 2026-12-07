@php
    $focalX = $form['focal_x'] ?? '50';
    $focalY = $form['focal_y'] ?? '50';
    $previewUrl = \Studeo\ContentLivewire\Support\ContentMarkup::safeUrl(is_string($form['preview_url'] ?? null) ? $form['preview_url'] : null);
    $frameOptions = is_array($presets['image_frames'] ?? null) ? $presets['image_frames'] : [];
    $uploadAllowed = $canUpload ?? true;
    $uploadError = $errors->first('mediaUpload');
    $stagedUploadName = is_string($form['staged_upload_name'] ?? null) ? trim($form['staged_upload_name']) : '';
    $uploadInputId = 'content-image-upload-'.($blockId ?? 'new');
    $uploadInputKey = $uploadInputId.'-'.substr(sha1((string) ($form['media_ref'] ?? '')), 0, 12);
    $canField = static fn (string $field): bool => ($editableFields ?? null) === null || in_array($field, $editableFields, true);
@endphp
<div class="space-y-4">
    @if ($canField('media_ref'))
        @if ($uploadAllowed)
            <div wire:key="{{ $uploadInputKey }}">
                <x-studeo::file-input
                    :id="$uploadInputId"
                    wire:model="mediaUpload"
                    data-content-image-upload
                    label="Upload image"
                    :accept="$uploadAccept ?? 'image/*'"
                    :max-size="($uploadMaxBytes ?? 0) > 0 ? $uploadMaxBytes : null"
                    :error="$uploadError !== '' ? $uploadError : null"
                />
            </div>
            @if ($stagedUploadName !== '' && $uploadError === '')
                <x-studeo::alert data-content-image-upload-staged variant="success">
                    {{ $stagedUploadName }} uploaded. Click Save changes to apply it to this block.
                </x-studeo::alert>
            @endif
        @else
            <x-studeo::alert variant="warning">
                Media uploads are not permitted for your account.
            </x-studeo::alert>
        @endif
    @endif

    @if ($canField('focal_x') || $canField('focal_y'))
        <div class="space-y-3">
            <div
                data-content-focal-surface
                tabindex="0"
                role="application"
                aria-label="Focal point picker"
                class="studeo-content-focal-surface relative h-44 w-full cursor-crosshair overflow-hidden rounded-(--studeo-radius-container) border border-(color:--studeo-color-border-strong) bg-(color:--studeo-color-field) focus-visible:outline-2 focus-visible:outline-(color:--studeo-color-focus-ring)"
            >
                @if (filled($previewUrl))
                    <img
                        src="{{ $previewUrl }}"
                        alt="Focal preview"
                        class="h-full w-full object-cover select-none"
                        style="object-position: {{ $focalX }}% {{ $focalY }}%"
                        draggable="false"
                    >
                @endif
                <span
                    data-content-focal-marker
                    aria-hidden="true"
                    class="studeo-content-focal-marker pointer-events-none absolute size-4 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-(color:--studeo-color-accent) shadow"
                    style="left: {{ $focalX }}%; top: {{ $focalY }}%"
                ></span>
            </div>

            <div class="grid grid-cols-2 gap-3">
                @if ($canField('focal_x'))
                    <x-studeo::input
                        wire:model.live="form.focal_x"
                        data-content-focal-x
                        data-content-focal-x-input
                        type="number"
                        label="Focal X (%)"
                        :value="$focalX"
                    />
                @endif
                @if ($canField('focal_y'))
                    <x-studeo::input
                        wire:model.live="form.focal_y"
                        data-content-focal-y
                        data-content-focal-y-input
                        type="number"
                        label="Focal Y (%)"
                        :value="$focalY"
                    />
                @endif
            </div>
        </div>
    @endif

    @if ($canField('alt_text'))
        <x-studeo::input
            wire:model="form.alt_text"
            data-content-image-alt
            label="Alt text"
            :value="$form['alt_text'] ?? ''"
        />
    @endif
    @if ($canField('title'))
        <x-studeo::input
            wire:model="form.title"
            label="Title"
            :value="$form['title'] ?? ''"
        />
    @endif
    @if ($canField('caption'))
        <x-studeo::input
            wire:model="form.caption"
            label="Caption"
            :value="$form['caption'] ?? ''"
        />
    @endif
    @if ($canField('link_url'))
        <x-studeo::input
            wire:model="form.link_url"
            label="Link URL"
            :value="$form['link_url'] ?? ''"
        />
    @endif
    @if ($canField('media_preset'))
        <x-studeo::input
            wire:model="form.media_preset"
            label="Media preset"
            :value="$form['media_preset'] ?? ''"
        />
    @endif

    @if ($canField('frame'))
        @if ($frameOptions !== [])
            <x-studeo::select
                wire:model="form.frame"
                label="Frame"
                placeholder="Default frame"
                :options="$frameOptions"
                :value="$form['frame'] ?? ''"
            />
        @else
            <x-studeo::input
                wire:model="form.frame"
                label="Frame"
                :value="$form['frame'] ?? ''"
            />
        @endif
    @endif

    @if ($canField('lightbox'))
        <x-studeo::switch
            wire:model="form.lightbox"
            label="Open in lightbox dialog"
            :checked="(bool) ($form['lightbox'] ?? false)"
        />
    @endif
</div>
