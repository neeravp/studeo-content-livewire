<?php

declare(strict_types=1);

use Illuminate\Config\Repository;
use Studeo\ContentLivewire\Support\BlockRendererRegistry;
use Studeo\ContentLivewire\Support\EmbedViewRegistry;

it('registers and resolves custom block renderer views and editor views', function (): void {
    $registry = BlockRendererRegistry::fromConfig([
        'resource_badge' => 'gallery.blocks.resource-badge',
        'callout' => [
            'view' => 'blocks.callout',
            'editor' => 'blocks.callout-editor',
        ],
    ]);

    expect($registry->has('resource_badge'))->toBeTrue()
        ->and($registry->viewFor('resource_badge'))->toBe('gallery.blocks.resource-badge')
        ->and($registry->editorViewFor('resource_badge'))->toBeNull()
        ->and($registry->viewFor('callout'))->toBe('blocks.callout')
        ->and($registry->editorViewFor('callout'))->toBe('blocks.callout-editor')
        ->and($registry->types())->toBe(['resource_badge', 'callout']);

    $registry->register('hero_stat', 'blocks.hero-stat', 'blocks.hero-stat-editor');
    expect($registry->viewFor('hero_stat'))->toBe('blocks.hero-stat');

    $registry->forget('hero_stat');
    expect($registry->has('hero_stat'))->toBeFalse();
});

it('fails closed for embeds unless content.embeds.enabled is true and provider is registered', function (): void {
    $config = new Repository(['content' => ['embeds' => ['enabled' => false]]]);

    $registry = EmbedViewRegistry::fromConfig([
        'youtube' => 'embeds.youtube',
    ], $config);

    expect($registry->has('youtube'))->toBeTrue()
        ->and($registry->viewFor('youtube'))->toBe('embeds.youtube')
        ->and($registry->isEnabled())->toBeFalse()
        ->and($registry->resolveView('youtube'))->toBeNull();

    $config->set('content.embeds.enabled', true);

    expect($registry->isEnabled())->toBeTrue()
        ->and($registry->resolveView('youtube'))->toBe('embeds.youtube')
        ->and($registry->resolveView('vimeo'))->toBeNull();

    $registry->register('vimeo', 'embeds.vimeo');
    expect($registry->resolveView('vimeo'))->toBe('embeds.vimeo')
        ->and($registry->providers())->toBe(['youtube', 'vimeo']);

    $registry->forget('vimeo');
    expect($registry->resolveView('vimeo'))->toBeNull();
});
