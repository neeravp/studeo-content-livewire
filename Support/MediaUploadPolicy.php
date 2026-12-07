<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Studeo\Content\Contracts\ContentMediaResolver;
use Studeo\Content\Data\MediaRequirementsData;

/**
 * Resolves per-preset image upload limits and accepted MIME types from ContentMediaResolver with config fallbacks.
 */
final class MediaUploadPolicy
{
    private const int DEFAULT_UPLOAD_MAX_KB = 10240;

    private const string DEFAULT_ACCEPT = 'image/*';

    public function __construct(
        private readonly ContentMediaResolver $mediaResolver,
        private readonly ConfigRepository $config,
    ) {}

    /**
     * @return array{max_bytes: int, max_kb: int, accept: string}
     */
    public function forPreset(?string $preset = null): array
    {
        $requirements = $this->mediaResolver->requirements($this->normalizePreset($preset));
        $maxKb = $this->resolveMaxKb($requirements);

        return [
            'max_bytes' => $this->resolveMaxBytes($requirements, $maxKb),
            'max_kb' => $maxKb,
            'accept' => $this->resolveAccept($requirements),
        ];
    }

    public function maxKilobytes(?string $preset = null): int
    {
        return $this->forPreset($preset)['max_kb'];
    }

    private function resolveMaxBytes(?MediaRequirementsData $requirements, int $maxKb): int
    {
        if ($this->hasPositiveMaxBytes($requirements)) {
            /** @var MediaRequirementsData $requirements */
            return $requirements->maxBytes;
        }

        return $maxKb * 1024;
    }

    private function resolveMaxKb(?MediaRequirementsData $requirements): int
    {
        if ($this->hasPositiveMaxBytes($requirements)) {
            /** @var MediaRequirementsData $requirements */
            return max(1, (int) ceil($requirements->maxBytes / 1024));
        }

        return $this->fallbackMaxKb();
    }

    private function resolveAccept(?MediaRequirementsData $requirements): string
    {
        if ($requirements === null) {
            return self::DEFAULT_ACCEPT;
        }

        $items = array_values(array_filter(
            array_map(static fn (string $mime): string => trim($mime), $requirements->accept),
            static fn (string $mime): bool => $mime !== '',
        ));

        return $items === [] ? self::DEFAULT_ACCEPT : implode(',', $items);
    }

    private function hasPositiveMaxBytes(?MediaRequirementsData $requirements): bool
    {
        return $requirements !== null && $requirements->maxBytes > 0;
    }

    private function fallbackMaxKb(): int
    {
        $configured = $this->config->get('content-livewire.upload_max_kb', self::DEFAULT_UPLOAD_MAX_KB);

        return is_numeric($configured) ? max(1, (int) $configured) : self::DEFAULT_UPLOAD_MAX_KB;
    }

    private function normalizePreset(?string $preset): ?string
    {
        if ($preset === null) {
            return null;
        }

        $trimmed = trim($preset);

        return $trimmed === '' ? null : $trimmed;
    }
}
