<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Gallery;

/**
 * Lists canonical dual-mode Content Blade components exposed under the configured prefix.
 */
final class ComponentCatalog
{
    /**
     * @return list<array{key: string, tag: string, group: string, mode: string, status: string}>
     */
    public static function all(): array
    {
        return [
            ['key' => 'document', 'tag' => '<x-content::document>', 'group' => 'Hierarchy', 'mode' => 'dual-mode', 'status' => 'provided'],
            ['key' => 'section', 'tag' => '<x-content::section>', 'group' => 'Hierarchy', 'mode' => 'dual-mode', 'status' => 'provided'],
            ['key' => 'article', 'tag' => '<x-content::article>', 'group' => 'Hierarchy', 'mode' => 'dual-mode', 'status' => 'provided'],
            ['key' => 'slot', 'tag' => '<x-content::slot>', 'group' => 'Hierarchy', 'mode' => 'dual-mode', 'status' => 'provided'],
            ['key' => 'block', 'tag' => '<x-content::block>', 'group' => 'Hierarchy', 'mode' => 'dual-mode', 'status' => 'provided'],
            ['key' => 'text', 'tag' => '<x-content::text>', 'group' => 'Core Block', 'mode' => 'dual-mode', 'status' => 'provided'],
            ['key' => 'list', 'tag' => '<x-content::list>', 'group' => 'Core Block', 'mode' => 'dual-mode', 'status' => 'provided'],
            ['key' => 'image', 'tag' => '<x-content::image>', 'group' => 'Core Block', 'mode' => 'dual-mode', 'status' => 'provided'],
            ['key' => 'cta', 'tag' => '<x-content::cta>', 'group' => 'Core Block', 'mode' => 'dual-mode', 'status' => 'provided'],
            ['key' => 'embed', 'tag' => '<x-content::embed>', 'group' => 'Core Block', 'mode' => 'dual-mode', 'status' => 'provided'],
        ];
    }
}
