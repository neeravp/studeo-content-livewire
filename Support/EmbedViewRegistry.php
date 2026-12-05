<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Illuminate\Contracts\Config\Repository as ConfigRepository;

/**
 * Maps allowlisted EmbedBlock providers to host Blade views while failing closed when disabled.
 */
final class EmbedViewRegistry
{
    /** @var array<string, string> */
    private array $views = [];

    public function __construct(
        private readonly ?ConfigRepository $config = null,
    ) {}

    /**
     * @param  array<string, mixed>  $configured
     */
    public static function fromConfig(array $configured, ?ConfigRepository $config = null): self
    {
        $registry = new self($config);

        foreach ($configured as $provider => $view) {
            if ($registry->isValidEntry($provider, $view)) {
                /** @var non-empty-string $provider */
                /** @var non-empty-string $view */
                $registry->register($provider, $view);
            }
        }

        return $registry;
    }

    public function register(string $provider, string $view): void
    {
        $this->views[$provider] = $view;
    }

    public function has(string $provider): bool
    {
        return isset($this->views[$provider]);
    }

    public function viewFor(string $provider): ?string
    {
        return $this->views[$provider] ?? null;
    }

    public function isEnabled(): bool
    {
        $enabled = $this->config === null
            ? config('content.embeds.enabled', false)
            : $this->config->get('content.embeds.enabled', false);

        return $enabled === true;
    }

    public function resolveView(string $provider): ?string
    {
        if (! $this->isEnabled()) {
            return null;
        }

        return $this->viewFor($provider);
    }

    /**
     * @return list<string>
     */
    public function providers(): array
    {
        return array_keys($this->views);
    }

    public function forget(string $provider): void
    {
        unset($this->views[$provider]);
    }

    private function isValidEntry(mixed $provider, mixed $view): bool
    {
        return is_string($provider)
            && $provider !== ''
            && is_string($view)
            && $view !== '';
    }
}
