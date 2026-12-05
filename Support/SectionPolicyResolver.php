<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Support;

use Studeo\Content\Contracts\ContentAuthorizationContext;
use Studeo\Content\Contracts\ContentAuthorizer;
use Studeo\Content\DocumentView;
use Studeo\Content\Enums\ContentAbility;
use Studeo\Content\Services\BlueprintRegistry;
use Studeo\Content\Support\Blueprints\SectionBlueprint;

/**
 * Resolves per-section capabilities, repeatable bounds, and actor abilities from BlueprintRegistry.
 */
final class SectionPolicyResolver
{
    public function __construct(
        private readonly BlueprintRegistry $blueprints,
        private readonly ContentAuthorizer $authorizer,
    ) {}

    public function forSection(?string $blueprintKey, ?string $sectionKey): SectionPolicy
    {
        $capabilities = $this->blueprints->sectionCapabilitiesFor($blueprintKey, $sectionKey);
        $sectionBlueprint = $this->findSectionBlueprint($blueprintKey, $sectionKey);

        if ($sectionBlueprint === null) {
            return new SectionPolicy($capabilities);
        }

        return new SectionPolicy(
            capabilities: $capabilities,
            isRepeatable: $sectionBlueprint->isRepeatable(),
            minArticles: $sectionBlueprint->minArticles(),
            maxArticles: $sectionBlueprint->maxArticles(),
        );
    }

    /**
     * @return array<string, SectionPolicy>
     */
    public function forDocument(DocumentView $view): array
    {
        $blueprintKey = $view->document()->blueprintKey;
        $policies = [];

        foreach ($view->sections() as $section) {
            if ($this->hasSectionKey($section->key)) {
                /** @var non-empty-string $sectionKey */
                $sectionKey = $section->key;
                $policies[$sectionKey] = $this->forSection($blueprintKey, $sectionKey);
            }
        }

        return $policies;
    }

    /**
     * @return array<string, bool>
     */
    public function abilitiesFor(?string $actorId, mixed $subject = null): array
    {
        $abilities = [];
        $hasActor = $this->isFilledString($actorId);

        foreach (ContentAbility::cases() as $ability) {
            $abilities[$ability->value] = $hasActor
                ? $this->allowsAbility((string) $actorId, $ability, $subject)
                : false;
        }

        return $abilities;
    }

    public function canEdit(?string $actorId, mixed $subject = null): bool
    {
        if (! $this->isFilledString($actorId)) {
            return false;
        }

        /** @var non-empty-string $actorId */
        return $this->allowsAbility($actorId, ContentAbility::DocumentViewDraft, $subject);
    }

    private function findSectionBlueprint(?string $blueprintKey, ?string $sectionKey): ?SectionBlueprint
    {
        if (! $this->canLookupSection($blueprintKey, $sectionKey)) {
            return null;
        }

        /** @var non-empty-string $blueprintKey */
        /** @var non-empty-string $sectionKey */
        return $this->blueprints->get($blueprintKey)->findSection($sectionKey);
    }

    private function allowsAbility(string $actorId, ContentAbility $ability, mixed $subject): bool
    {
        return $this->authorizer->allows(new ContentAuthorizationContext(
            actorId: $actorId,
            ability: $ability,
            subject: $subject,
        ));
    }

    /**
     * @phpstan-assert-if-true non-empty-string $blueprintKey
     * @phpstan-assert-if-true non-empty-string $sectionKey
     */
    private function canLookupSection(?string $blueprintKey, ?string $sectionKey): bool
    {
        return $this->isFilledString($blueprintKey)
            && $this->isFilledString($sectionKey)
            && $this->blueprints->has($blueprintKey);
    }

    private function hasSectionKey(?string $key): bool
    {
        return $this->isFilledString($key);
    }

    /**
     * @phpstan-assert-if-true non-empty-string $value
     */
    private function isFilledString(?string $value): bool
    {
        return $value !== null && $value !== '';
    }
}
