<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\Contracts\ContentAuthorizationContext;
use Studeo\Content\Contracts\ContentAuthorizer;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config(['content-livewire.layout' => 'components.layouts.harness']);
        config(['content-livewire.presets' => [
            'section_variants' => ['default', 'accent', 'subtle'],
            'article_layouts' => ['default', 'split', 'card'],
            'article_variants' => ['default', 'featured'],
            'image_frames' => ['rounded', 'bordered', 'elevated'],
            'cta_variants' => ['primary', 'secondary', 'ghost'],
            'list_variants' => ['bullet', 'numbered', 'key_value', 'accordion', 'cards'],
        ]]);

        $this->app->bind(ContentAuthorizer::class, fn (): ContentAuthorizer => new class implements ContentAuthorizer
        {
            public function allows(ContentAuthorizationContext $context): bool
            {
                if (app()->bound('session') && ! app()->runningInConsole()) {
                    $allowed = session()->get('harness_allowed_abilities');
                    if (is_array($allowed)) {
                        return in_array($context->ability->value, $allowed, true);
                    }

                    $denied = session()->get('harness_denied_abilities');
                    if (is_array($denied) && in_array($context->ability->value, $denied, true)) {
                        return false;
                    }
                }

                return $context->actorId !== 'user-reader';
            }
        });

        $this->app->bind(ContentActorResolver::class, fn (): ContentActorResolver => new class implements ContentActorResolver
        {
            public function resolveActorId(): ?string
            {
                if (! app()->bound('session') || app()->runningInConsole()) {
                    return null;
                }

                $actorId = session()->get('harness_actor_id');

                return is_string($actorId) && $actorId !== '' ? $actorId : null;
            }
        });
    }
}
