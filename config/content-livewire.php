<?php

declare(strict_types=1);

return [
    'component_prefix' => 'content',
    'layout' => 'content-livewire::layouts.gallery',
    'upload_max_kb' => 10240,
    'editor' => [
        'hide_empty_article_controls' => false,
        'hide_empty_section_controls' => false,
    ],
    'embeds' => [],
    'custom_blocks' => [],
    'presets' => [
        'section_variants' => [],
        'article_layouts' => [],
        'article_variants' => [],
        'image_frames' => [],
        'cta_variants' => [],
        'list_variants' => ['bullet', 'numbered', 'key_value', 'accordion', 'cards'],
    ],
];
