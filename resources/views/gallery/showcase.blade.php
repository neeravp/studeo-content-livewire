@php
    $layout = config('content-livewire.layout', 'content-livewire::layouts.gallery');
@endphp
@component($layout, ['title' => $summary['title'].' — Content Livewire Gallery'])
<div class="mx-auto max-w-5xl space-y-6 px-4 py-8">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-(color:--studeo-color-border) pb-4">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide">{{ $summary['blueprintKey'] ?? 'freeform' }}</p>
            <h1 class="text-2xl font-bold">{{ $summary['title'] }}</h1>
            <p class="mt-1 text-sm">{{ $summary['summary'] }}</p>
        </div>
        <a href="{{ route('content-livewire-gallery.index') }}" class="text-sm font-medium underline">All showcases</a>
    </div>

    @if ($archetype === 'fluxnrg')
        <x-content::document :view="$documentView" class="space-y-8">
            <x-content::section key="hero" class="rounded-lg border border-(color:--studeo-color-border) p-6">
                <x-content::article path="hero.intro" class="grid gap-6 md:grid-cols-2">
                    <div class="space-y-4">
                        <x-content::slot name="main" class="space-y-3" />
                        <x-content::slot name="actions" />
                    </div>
                    <x-content::slot name="media" />
                </x-content::article>
            </x-content::section>

            <x-content::section key="pillars" class="space-y-4">
                <h2 class="text-xl font-semibold">{{ $documentView->section('pillars')?->heading }}</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($documentView->section('pillars')?->visibleArticles() ?? [] as $pillar)
                        <x-content::article :article="$pillar" class="rounded-lg border border-(color:--studeo-color-border) p-4">
                            <x-content::slot name="default" class="space-y-3" />
                        </x-content::article>
                    @endforeach
                </div>
            </x-content::section>
        </x-content::document>
    @elseif ($archetype === 'kjkce')
        <x-content::document :view="$documentView" class="space-y-8">
            <x-content::section key="overview" class="rounded-lg border border-(color:--studeo-color-border) p-6">
                <x-content::article path="overview.welcome">
                    <x-content::slot name="default" class="space-y-3" />
                </x-content::article>
            </x-content::section>

            <x-content::section key="academics" class="rounded-lg border border-(color:--studeo-color-border) p-6">
                <x-content::article path="academics.curriculum" class="grid gap-6 md:grid-cols-2">
                    <x-content::slot name="main" class="space-y-3" />
                    <x-content::slot name="media" />
                </x-content::article>
            </x-content::section>

            <x-content::section key="highlights" class="space-y-4">
                <h2 class="text-xl font-semibold">{{ $documentView->section('highlights')?->heading }}</h2>
                @foreach ($documentView->section('highlights')?->visibleArticles() ?? [] as $highlight)
                    <x-content::article :article="$highlight" class="rounded-lg border border-(color:--studeo-color-border) p-4">
                        <x-content::slot name="default" />
                    </x-content::article>
                @endforeach
            </x-content::section>
        </x-content::document>
    @elseif ($archetype === 'pmctquest')
        <x-content::document :view="$documentView" class="space-y-8">
            <x-content::section key="overview" class="rounded-lg border border-(color:--studeo-color-border) p-6">
                <x-content::article path="overview.summary" class="space-y-4">
                    <x-content::slot name="main" />
                    <x-content::slot name="actions" />
                </x-content::article>
            </x-content::section>

            <x-content::section key="tracks" class="space-y-4">
                <h2 class="text-xl font-semibold">{{ $documentView->section('tracks')?->heading }}</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($documentView->section('tracks')?->visibleArticles() ?? [] as $track)
                        <x-content::article :article="$track" class="rounded-lg border border-(color:--studeo-color-border) p-4">
                            <div class="flex items-start justify-between gap-4">
                                <x-content::slot name="main" class="space-y-3" />
                                <x-content::slot name="aside" />
                            </div>
                        </x-content::article>
                    @endforeach
                </div>
            </x-content::section>
        </x-content::document>
    @else
        <x-content::document :view="$documentView" class="space-y-8" />
    @endif
</div>
@endcomponent
