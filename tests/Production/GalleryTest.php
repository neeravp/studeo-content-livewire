<?php

declare(strict_types=1);

use Studeo\Content\Services\BlueprintRegistry;

use function Pest\Laravel\get;

it('does not register the gallery route or gallery blueprints in production environment', function (): void {
    expect(app(BlueprintRegistry::class)->has('gallery.repeatable'))->toBeFalse();

    get('/content-livewire-gallery')->assertNotFound();
    get('/content-livewire-gallery/fluxnrg')->assertNotFound();
    get('/content-livewire-gallery/media/solar.svg')->assertNotFound();
    get('/content-livewire-gallery/editor/editorial')->assertNotFound();
    get('/content-livewire-gallery/editor/repeatable')->assertNotFound();
    get('/content-livewire-gallery/editor/freeform')->assertNotFound();
});
