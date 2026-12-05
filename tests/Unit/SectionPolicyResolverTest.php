<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Studeo\Content\Contracts\ContentAuthorizationContext;
use Studeo\Content\Contracts\ContentAuthorizer;
use Studeo\Content\Data\ContentCapabilitiesData;
use Studeo\Content\Data\DocumentData;
use Studeo\Content\Data\SectionData;
use Studeo\Content\DocumentView;
use Studeo\Content\Enums\ContentAbility;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Services\BlueprintRegistry;
use Studeo\Content\Services\JsonBlueprintLoader;
use Studeo\Content\Services\PhpBlueprintLoader;
use Studeo\Content\Services\YamlBlueprintLoader;
use Studeo\Content\Support\ContentCapabilities;
use Studeo\ContentLivewire\Support\SectionPolicyResolver;

function loadContentBlueprintFixtures(): BlueprintRegistry
{
    $files = new Filesystem;
    $fixtures = dirname(__DIR__, 3).'/Content/tests/Fixtures/Blueprints';
    $registry = new BlueprintRegistry;
    $registry->register((new PhpBlueprintLoader($files))->load("{$fixtures}/fluxnrg_landing.php"));
    $registry->register((new JsonBlueprintLoader($files))->load("{$fixtures}/kjkce_department.json"));
    $registry->register((new YamlBlueprintLoader($files))->load("{$fixtures}/pmctquest_tracks.yaml"));

    return $registry;
}

it('resolves per-section capabilities and repeatable bounds from BlueprintRegistry', function (): void {
    $registry = loadContentBlueprintFixtures();
    $authorizer = new class implements ContentAuthorizer
    {
        public function allows(ContentAuthorizationContext $context): bool
        {
            return true;
        }
    };
    $resolver = new SectionPolicyResolver($registry, $authorizer);

    $heroPolicy = $resolver->forSection('fluxnrg.landing', 'hero');
    $pillarsPolicy = $resolver->forSection('fluxnrg.landing', 'pillars');
    $highlightsPolicy = $resolver->forSection('kjkce.department', 'highlights');
    $tracksPolicy = $resolver->forSection('pmctquest.tracks', 'tracks');
    $freeformPolicy = $resolver->forSection(null, 'custom');

    expect($heroPolicy->isRepeatable)->toBeFalse()
        ->and($heroPolicy->capabilities->canAddArticles)->toBeFalse()
        ->and($heroPolicy->capabilities->canEditContent)->toBeTrue()
        ->and($pillarsPolicy->isRepeatable)->toBeTrue()
        ->and($pillarsPolicy->minArticles)->toBe(1)
        ->and($pillarsPolicy->maxArticles)->toBe(4)
        ->and($pillarsPolicy->capabilities->canAddArticles)->toBeTrue()
        ->and($pillarsPolicy->capabilities->canDeleteArticles)->toBeTrue()
        ->and($highlightsPolicy->isRepeatable)->toBeTrue()
        ->and($highlightsPolicy->minArticles)->toBe(0)
        ->and($highlightsPolicy->maxArticles)->toBe(6)
        ->and($tracksPolicy->isRepeatable)->toBeTrue()
        ->and($tracksPolicy->minArticles)->toBe(2)
        ->and($tracksPolicy->maxArticles)->toBe(5)
        ->and($freeformPolicy->isRepeatable)->toBeFalse()
        ->and($freeformPolicy->capabilities->canAddSections)->toBeTrue();

    $view = new DocumentView(new DocumentData(
        id: 1,
        documentableType: 'page',
        documentableId: '10',
        state: DocumentState::Published,
        blueprintKey: 'fluxnrg.landing',
        version: 1,
        publishedAt: '2026-11-24T00:00:00Z',
        capabilities: ContentCapabilitiesData::fromCapabilities(ContentCapabilities::locked()),
        sections: [
            new SectionData(10, 'hero', 0, null, 'Hero', null, null, null, true, []),
            new SectionData(11, 'pillars', 1, null, 'Pillars', null, null, null, true, []),
        ],
    ));

    $policies = $resolver->forDocument($view);

    expect(array_keys($policies))->toBe(['hero', 'pillars'])
        ->and($policies['pillars']->toArray()['is_repeatable'])->toBeTrue()
        ->and($policies['pillars']->toArray()['min_articles'])->toBe(1)
        ->and($policies['pillars']->toArray()['max_articles'])->toBe(4);
});

it('evaluates actor abilities and canEdit fail-closed', function (): void {
    $registry = new BlueprintRegistry;
    $authorizer = new class implements ContentAuthorizer
    {
        public function allows(ContentAuthorizationContext $context): bool
        {
            return $context->actorId === 'editor-1'
                && $context->ability !== ContentAbility::DocumentPublish;
        }
    };

    $resolver = new SectionPolicyResolver($registry, $authorizer);

    $guestAbilities = $resolver->abilitiesFor(null);
    $emptyActorAbilities = $resolver->abilitiesFor('');
    $readerAbilities = $resolver->abilitiesFor('reader-1');
    $editorAbilities = $resolver->abilitiesFor('editor-1');

    expect($resolver->canEdit(null))->toBeFalse()
        ->and($resolver->canEdit(''))->toBeFalse()
        ->and($resolver->canEdit('reader-1'))->toBeFalse()
        ->and($resolver->canEdit('editor-1'))->toBeTrue()
        ->and(array_filter($guestAbilities))->toBe([])
        ->and(array_filter($emptyActorAbilities))->toBe([])
        ->and(array_filter($readerAbilities))->toBe([])
        ->and($editorAbilities[ContentAbility::DocumentViewDraft->value])->toBeTrue()
        ->and($editorAbilities[ContentAbility::BlockUpdate->value])->toBeTrue()
        ->and($editorAbilities[ContentAbility::DocumentPublish->value])->toBeFalse();
});
