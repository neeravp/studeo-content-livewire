<?php

declare(strict_types=1);

use Studeo\ContentLivewire\Gallery\ComponentCatalog;
use Studeo\ContentLivewire\Gallery\ShowcaseCatalog;

use function Pest\Laravel\get;

it('renders the content livewire gallery in testing environment with noindex headers and all 10 primitives', function (): void {
    $response = get('/content-livewire-gallery');

    $response->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertSee('Content Livewire Gallery')
        ->assertSee('content-token-probe')
        ->assertSee('content-primary-probe');

    foreach (ComponentCatalog::all() as $component) {
        $response->assertSee('data-component="'.$component['key'].'"', false)
            ->assertSee($component['tag'])
            ->assertSee('provided');
    }

    foreach (ShowcaseCatalog::summaries() as $showcase) {
        $response->assertSee('data-showcase-link="'.$showcase['slug'].'"', false);
    }
});

it('renders all four archetype showcases and deterministic SVG media with zero editor markup', function (): void {
    $fluxnrg = get('/content-livewire-gallery/fluxnrg');
    $fluxnrg->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('object-position: 50% 45%', false)
        ->assertSee('/content-livewire-gallery/media/solar.svg', false)
        ->assertSee('/content-livewire-gallery/media/pillar.svg', false)
        ->assertDontSee('Microgrid Control visual');

    preg_match('/<div[^>]*data-content-document="fluxnrg\.landing"[^>]*>.*?<\/div>\s*<\/div>/s', (string) $fluxnrg->getContent(), $docMatch);
    $documentHtml = $docMatch[0] ?? '';

    expect($documentHtml)->toContain('data-content-section="hero"')
        ->and($documentHtml)->not->toContain('wire:')
        ->and($documentHtml)->not->toContain('contenteditable')
        ->and($documentHtml)->not->toContain('data-studeo-scope');

    $kjkce = get('/content-livewire-gallery/kjkce');
    $kjkce->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('object-position: 52.5% 38%', false)
        ->assertSee('data-content-lightbox', false)
        ->assertSee('/academics/honors', false);

    $pmctquest = get('/content-livewire-gallery/pmctquest');
    $pmctquest->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('rel="noopener noreferrer"', false)
        ->assertSee('data-resource-badge="CORE"', false)
        ->assertSee('CORE');

    $freeform = get('/content-livewire-gallery/freeform');
    $freeform->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<details', false)
        ->assertSee('<dl', false)
        ->assertSee('<ol', false)
        ->assertDontSee('Hidden block should not render')
        ->assertDontSee('Hidden Section Should Not Render')
        ->assertDontSee('Should stay hidden');

    $media = get('/content-livewire-gallery/media/solar.svg');
    $media->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<svg', false);
});
