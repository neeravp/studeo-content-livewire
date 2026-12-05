<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Studeo\Content\DocumentView;

/**
 * Immutable frame representing an active rendered DocumentView and its resolved editor permissions.
 */
final readonly class DocumentFrame
{
    /**
     * @param  array<string, SectionPolicy>  $sectionPolicies
     * @param  array<string, bool>  $abilities
     */
    public function __construct(
        public DocumentView $view,
        public bool $editable = false,
        public bool $preview = false,
        public ?string $actorId = null,
        public array $sectionPolicies = [],
        public array $abilities = [],
        public bool $hideEmptyArticleControls = false,
        public bool $hideEmptySectionControls = false,
    ) {}
}
