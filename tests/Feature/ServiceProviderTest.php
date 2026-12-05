<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;
use Studeo\Content\Content;
use Studeo\ContentLivewire\ContentLivewireServiceProvider;

it('merges configuration defaults, registers publish tag, Blade prefix, and InstallCommand without calling Content::ignoreRoutes()', function (): void {
    $kernel = app(Kernel::class);
    $blade = app(BladeCompiler::class);

    expect(config('content-livewire.component_prefix'))->toBe('content')
        ->and(config('content-livewire.layout'))->toBe('content-livewire::layouts.gallery')
        ->and(config('content-livewire.upload_max_kb'))->toBe(10240)
        ->and(config('content-livewire.editor.hide_empty_article_controls'))->toBeFalse()
        ->and(config('content-livewire.presets.list_variants'))->toBe(['bullet', 'numbered', 'key_value', 'accordion', 'cards'])
        ->and(ServiceProvider::pathsToPublish(ContentLivewireServiceProvider::class, 'content-livewire-config'))->not->toBeEmpty()
        ->and(array_column($blade->getAnonymousComponentPaths(), 'prefix'))->toContain('content')
        ->and($kernel->all())->toHaveKey('content-livewire:install')
        ->and(Content::routesAreIgnored())->toBeFalse();
});
