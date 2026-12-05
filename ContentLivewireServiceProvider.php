<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;
use Livewire\Livewire;
use Studeo\Content\Services\BlueprintRegistry;
use Studeo\ContentLivewire\Console\InstallCommand;
use Studeo\ContentLivewire\Gallery\GalleryBlueprints;
use Studeo\ContentLivewire\Livewire\BlockInspectorDrawer;
use Studeo\ContentLivewire\Livewire\BlockLiveFrame;
use Studeo\ContentLivewire\Livewire\DocumentCanvas;
use Studeo\ContentLivewire\Livewire\DraftToolbar;
use Studeo\ContentLivewire\Livewire\InlineTextEditor;
use Studeo\ContentLivewire\Livewire\StructuralActionBar;
use Studeo\ContentLivewire\Livewire\StructuralInspectorDrawer;
use Studeo\ContentLivewire\Support\BlockRendererRegistry;
use Studeo\ContentLivewire\Support\ContentRenderContext;
use Studeo\ContentLivewire\Support\EmbedViewRegistry;

/**
 * Registers Studeo Content Livewire configuration, views, translations, Blade prefix, installer, and gallery.
 */
final class ContentLivewireServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/content-livewire.php', 'content-livewire');

        $this->app->scopedIf(ContentRenderContext::class);

        $this->app->singletonIf(BlockRendererRegistry::class, static function ($app): BlockRendererRegistry {
            /** @var array<string, mixed> $configured */
            $configured = $app->make(ConfigRepository::class)->get('content-livewire.custom_blocks', []);

            return BlockRendererRegistry::fromConfig($configured);
        });

        $this->app->singletonIf(EmbedViewRegistry::class, static function ($app): EmbedViewRegistry {
            $config = $app->make(ConfigRepository::class);
            /** @var array<string, mixed> $configured */
            $configured = $config->get('content-livewire.embeds', []);

            return EmbedViewRegistry::fromConfig($configured, $config);
        });
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/resources/views', 'content-livewire');
        $this->loadTranslationsFrom(__DIR__.'/resources/lang', 'content-livewire');
        $this->registerComponentPrefix();
        $this->registerLivewireComponents();

        $this->publishes([
            __DIR__.'/config/content-livewire.php' => $this->app->configPath('content-livewire.php'),
        ], 'content-livewire-config');

        $this->registerGalleryRoutes();

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class]);
        }
    }

    private function registerComponentPrefix(): void
    {
        $prefix = $this->componentPrefix();

        $this->callAfterResolving('blade.compiler', static function (BladeCompiler $blade) use ($prefix): void {
            $blade->componentNamespace('Studeo\\ContentLivewire\\Support\\Components', $prefix);
            $blade->anonymousComponentPath(__DIR__.'/resources/views/components', $prefix);

            if ($prefix !== 'content-livewire') {
                $blade->componentNamespace('Studeo\\ContentLivewire\\Support\\Components', 'content-livewire');
                $blade->anonymousComponentPath(__DIR__.'/resources/views/components', 'content-livewire');
            }
        });
    }

    private function registerLivewireComponents(): void
    {
        if (! $this->app->bound('livewire')) {
            return;
        }

        Livewire::component('content-livewire.document-canvas', DocumentCanvas::class);
        Livewire::component('content-livewire.draft-toolbar', DraftToolbar::class);
        Livewire::component('content-livewire.inline-text-editor', InlineTextEditor::class);
        Livewire::component('content-livewire.block-live-frame', BlockLiveFrame::class);
        Livewire::component('content-livewire.block-inspector-drawer', BlockInspectorDrawer::class);
        Livewire::component('content-livewire.structural-inspector-drawer', StructuralInspectorDrawer::class);
        Livewire::component('content-livewire.structural-action-bar', StructuralActionBar::class);
    }

    private function registerGalleryRoutes(): void
    {
        if (! $this->canRegisterGalleryRoutes()) {
            return;
        }

        $this->callAfterResolving(BlueprintRegistry::class, static function (BlueprintRegistry $registry): void {
            GalleryBlueprints::register($registry);
        });

        $this->loadRoutesFrom(__DIR__.'/routes/gallery.php');
    }

    private function canRegisterGalleryRoutes(): bool
    {
        return $this->app->bound('router') && $this->app->environment(['local', 'testing']);
    }

    private function componentPrefix(): string
    {
        $configured = config('content-livewire.component_prefix', 'content');

        return $this->isNonEmptyString($configured) ? (string) $configured : 'content';
    }

    private function isNonEmptyString(mixed $value): bool
    {
        return is_string($value) && $value !== '';
    }
}
