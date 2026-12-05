<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Illuminate\Contracts\Support\Arrayable;
use Studeo\Content\Data\ContentCapabilitiesData;
use Studeo\Content\Support\ContentCapabilities;

/**
 * Immutable per-section capability and repeatable-article policy resolved from a blueprint.
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class SectionPolicy implements Arrayable
{
    public function __construct(
        public ContentCapabilities $capabilities,
        public bool $isRepeatable = false,
        public int $minArticles = 0,
        public ?int $maxArticles = null,
    ) {}

    /**
     * @return array{
     *     is_repeatable: bool,
     *     min_articles: int,
     *     max_articles: int|null,
     *     capabilities: array<string, mixed>
     * }
     */
    public function toArray(): array
    {
        return [
            'is_repeatable' => $this->isRepeatable,
            'min_articles' => $this->minArticles,
            'max_articles' => $this->maxArticles,
            'capabilities' => ContentCapabilitiesData::fromCapabilities($this->capabilities)->toArray(),
        ];
    }
}
