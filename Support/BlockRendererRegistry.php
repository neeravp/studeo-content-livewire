<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

/**
 * Maps custom BlockTypeRegistry block types to host Blade views and optional edit-mode views.
 */
final class BlockRendererRegistry
{
    /** @var array<string, array{view: string, editor: string|null}> */
    private array $renderers = [];

    /**
     * @param  array<string, mixed>  $configured
     */
    public static function fromConfig(array $configured): self
    {
        $registry = new self;

        foreach ($configured as $type => $entry) {
            if (is_string($type)) {
                $registry->registerConfigEntry($type, $entry);
            }
        }

        return $registry;
    }

    public function register(string $type, string $view, ?string $editorView = null): void
    {
        $this->renderers[$type] = [
            'view' => $view,
            'editor' => $editorView,
        ];
    }

    public function has(string $type): bool
    {
        return isset($this->renderers[$type]);
    }

    public function viewFor(string $type): ?string
    {
        return $this->renderers[$type]['view'] ?? null;
    }

    public function editorViewFor(string $type): ?string
    {
        return $this->renderers[$type]['editor'] ?? null;
    }

    /**
     * @return list<string>
     */
    public function types(): array
    {
        return array_keys($this->renderers);
    }

    public function forget(string $type): void
    {
        unset($this->renderers[$type]);
    }

    private function registerConfigEntry(string $type, mixed $entry): void
    {
        if ($this->isNonEmptyString($entry)) {
            $this->register($type, $entry);

            return;
        }

        if (is_array($entry) && $this->isNonEmptyString($entry['view'] ?? null)) {
            $editor = $entry['editor'] ?? null;
            $this->register($type, (string) $entry['view'], $this->isNonEmptyString($editor) ? $editor : null);
        }
    }

    /**
     * @phpstan-assert-if-true non-empty-string $value
     */
    private function isNonEmptyString(mixed $value): bool
    {
        return is_string($value) && $value !== '';
    }
}
