<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Install;

use Illuminate\Filesystem\Filesystem;

/**
 * Represents a host asset file and the import/source directives required by studeo/content-livewire.
 */
final readonly class HostFile
{
    /**
     * @param  list<string>  $lines
     */
    public function __construct(
        public string $path,
        public string $entry,
        private string $absolute,
        private array $lines,
        private Filesystem $files,
    ) {}

    public function exists(): bool
    {
        return $this->files->isFile($this->absolute);
    }

    /**
     * @return list<string>
     */
    public function missing(): array
    {
        $contents = $this->exists() ? $this->withDoubleQuotes($this->files->get($this->absolute)) : '';

        return array_values(array_filter(
            $this->lines,
            fn (string $line): bool => ! str_contains($contents, $this->withDoubleQuotes($line)),
        ));
    }

    public function complete(): bool
    {
        return $this->missing() === [];
    }

    private function withDoubleQuotes(string $text): string
    {
        return str_replace("'", '"', $text);
    }
}
