<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Studeo\Content\Contracts\ContentActorResolver;
use Studeo\Content\Contracts\ContentAuthorizationContext;
use Studeo\Content\Contracts\ContentAuthorizer;
use Studeo\Content\Data\ArticleData;
use Studeo\Content\Data\BlockData;
use Studeo\Content\Data\ContentCapabilitiesData;
use Studeo\Content\Data\CtaBlockData;
use Studeo\Content\Data\DocumentData;
use Studeo\Content\Data\EmbedBlockData;
use Studeo\Content\Data\ImageBlockData;
use Studeo\Content\Data\ListBlockData;
use Studeo\Content\Data\ListItemData;
use Studeo\Content\Data\ResolvedMediaData;
use Studeo\Content\Data\SectionData;
use Studeo\Content\Data\TextBlockData;
use Studeo\Content\DocumentView;
use Studeo\Content\Enums\CtaTarget;
use Studeo\Content\Enums\DocumentState;
use Studeo\Content\Enums\TextFormat;
use Studeo\Content\Support\ContentCapabilities;
use Studeo\ContentLivewire\ContentLivewireServiceProvider;
use Studeo\ContentLivewire\Support\BlockRendererRegistry;
use Studeo\ContentLivewire\Support\EmbedViewRegistry;

function buildKitchenSinkDocumentView(): DocumentView
{
    $nestedListItems = [
        new ListItemData(
            id: 1,
            parentId: null,
            position: 0,
            label: 'Undergraduate',
            body: 'Four-year accredited program.',
            url: '/academics/undergrad',
            icon: 'academic-cap',
            children: [
                new ListItemData(2, 1, 0, 'Honors Track', 'Capstone thesis.', 'javascript:alert(1)', null, []),
                new ListItemData(3, 1, 1, 'Safe External', null, 'https://example.edu/honors', null, []),
            ],
        ),
    ];

    $heroIntro = new ArticleData(
        id: 11,
        key: 'intro',
        position: 0,
        layout: 'split',
        variant: 'featured',
        eyebrow: 'Energy',
        heading: 'Microgrids',
        subheading: null,
        icon: null,
        isVisible: true,
        blocks: [
            new BlockData(1, 'text', 'main', 'headline', 0, true, new TextBlockData(
                title: 'FluxNRG Platform',
                content: '<script>alert("xss")</script>',
                format: TextFormat::Plain,
                renderedHtml: '<p>ignored</p>',
            )),
            new BlockData(2, 'text', 'main', 'body_html', 1, true, new TextBlockData(
                title: null,
                content: '<p>Grid-ready <strong>microgrids</strong>.</p>',
                format: TextFormat::Html,
                renderedHtml: '<p>Grid-ready <strong>microgrids</strong>.</p>',
            )),
            new BlockData(3, 'image', 'media', 'hero_visual', 0, true, new ImageBlockData(
                mediaRef: 'media-1',
                mediaPreset: 'hero',
                title: 'Solar Array',
                altText: 'FluxNRG solar array',
                caption: 'Clean power generation',
                linkUrl: '/gallery/solar',
                focalX: 52.5,
                focalY: 38.0,
                frame: 'rounded',
                lightbox: true,
                media: new ResolvedMediaData(
                    mediaRef: 'media-1',
                    preset: 'hero',
                    url: '/media/solar.svg',
                    srcset: '/media/solar-640.svg 640w, /media/solar.svg 1280w',
                    width: 1280,
                    height: 720,
                    mimeType: 'image/svg+xml',
                ),
            )),
            new BlockData(4, 'image', 'media', 'empty_slot', 1, true, new ImageBlockData(
                mediaRef: null,
                mediaPreset: null,
                title: null,
                altText: 'Missing image',
                caption: null,
                linkUrl: null,
                focalX: null,
                focalY: null,
                frame: null,
                lightbox: false,
                media: null,
            )),
            new BlockData(5, 'cta', 'actions', 'primary_cta', 0, true, new CtaBlockData(
                label: 'Apply Now',
                url: 'https://pmctquest.com/apply',
                target: CtaTarget::Blank,
                variant: 'primary',
                icon: 'arrow-right',
            )),
            new BlockData(6, 'cta', 'actions', 'evil_cta', 1, true, new CtaBlockData(
                label: 'Evil',
                url: 'javascript:alert(1)',
                target: CtaTarget::Self,
            )),
            new BlockData(7, 'embed', 'main', 'video', 2, true, new EmbedBlockData(
                provider: 'youtube',
                reference: 'abc123',
                params: ['start' => 10],
                resolved: ['title' => 'Overview Video'],
            )),
            new BlockData(8, 'resource_badge', 'aside', 'level', 0, true, [
                'code' => 'CORE',
                'tier' => 'intermediate',
            ]),
            new BlockData(9, 'text', 'main', 'hidden_block', 3, false, new TextBlockData(
                title: null,
                content: 'Hidden text secret',
                format: TextFormat::Plain,
                renderedHtml: '<p>Hidden text secret</p>',
            )),
        ],
    );

    $unkeyedPillar = new ArticleData(
        id: 12,
        key: null,
        position: 0,
        layout: 'card',
        variant: null,
        eyebrow: null,
        heading: 'Pillar One',
        subheading: null,
        icon: null,
        isVisible: true,
        blocks: [
            new BlockData(10, 'list', 'default', 'programs', 0, true, new ListBlockData(
                title: 'Programs',
                intro: 'Track options',
                outro: 'Updated annually',
                variant: 'cards',
                items: $nestedListItems,
            )),
            new BlockData(11, 'list', 'default', 'faq', 1, true, new ListBlockData(
                title: 'FAQ',
                intro: null,
                outro: null,
                variant: 'accordion',
                items: [new ListItemData(4, null, 0, 'How long?', 'Four years.', null, null, [])],
            )),
            new BlockData(12, 'list', 'default', 'specs', 2, true, new ListBlockData(
                title: null,
                intro: null,
                outro: null,
                variant: 'key_value',
                items: [new ListItemData(5, null, 0, 'Credits', '120', null, null, [])],
            )),
            new BlockData(13, 'list', 'default', 'steps', 3, true, new ListBlockData(
                title: null,
                intro: null,
                outro: null,
                variant: 'numbered',
                items: [new ListItemData(6, null, 0, 'Apply', null, null, null, [])],
            )),
        ],
    );

    $hiddenSection = new SectionData(
        id: 2,
        key: 'hidden_sec',
        position: 2,
        eyebrow: null,
        heading: 'Secret Section',
        subheading: null,
        icon: null,
        variant: null,
        isVisible: false,
        articles: [],
    );

    return new DocumentView(new DocumentData(
        id: 1,
        documentableType: 'page',
        documentableId: '1',
        state: DocumentState::Published,
        blueprintKey: 'fluxnrg.landing',
        version: 1,
        publishedAt: '2026-11-24T00:00:00Z',
        capabilities: ContentCapabilitiesData::fromCapabilities(ContentCapabilities::locked()),
        sections: [
            new SectionData(1, 'hero', 0, 'Renewable', 'Clean Power', 'At scale', null, 'dark', true, [$heroIntro]),
            new SectionData(3, 'pillars', 1, null, 'Core Pillars', null, null, null, true, [$unkeyedPillar]),
            $hiddenSection,
        ],
    ));
}

it('renders pure semantic HTML with zero Livewire or editor markup in public mode', function (): void {
    $view = buildKitchenSinkDocumentView();

    $html = Blade::render('<x-content::document :view="$view" />', ['view' => $view]);

    expect($html)
        ->toContain('data-content-section="hero"')
        ->toContain('data-content-variant="dark"')
        ->toContain('data-content-article="intro"')
        ->toContain('data-content-layout="split"')
        ->toContain('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;')
        ->toContain('<p>Grid-ready <strong>microgrids</strong>.</p>')
        ->toContain('object-position: 52.5% 38%')
        ->toContain('src="/media/solar.svg"')
        ->toContain('srcset="/media/solar-640.svg 640w, /media/solar.svg 1280w"')
        ->toContain('data-content-lightbox')
        ->toContain('data-content-lightbox-open')
        ->toContain('data-content-lightbox-close')
        ->toContain('href="https://pmctquest.com/apply"')
        ->toContain('rel="noopener noreferrer"')
        ->toContain('href="/academics/undergrad"')
        ->toContain('href="https://example.edu/honors"')
        ->toContain('<details')
        ->toContain('<dl')
        ->toContain('<ol')
        ->not()->toContain('wire:')
        ->not()->toContain('livewire')
        ->not()->toContain('contenteditable')
        ->not()->toContain('data-studeo-scope')
        ->not()->toContain('Hidden text secret')
        ->not()->toContain('Secret Section')
        ->not()->toContain('Missing image')
        ->not()->toContain('javascript:alert(1)')
        ->not()->toContain('Evil');
});

it('fails closed for edit mode when no actor or unauthorized actor is present', function (): void {
    $view = buildKitchenSinkDocumentView();

    app()->bind(ContentActorResolver::class, fn (): ContentActorResolver => new class implements ContentActorResolver
    {
        public ?string $actorId = 'reader-only';

        public function resolveActorId(): ?string
        {
            return $this->actorId;
        }
    });

    app()->bind(ContentAuthorizer::class, fn (): ContentAuthorizer => new class implements ContentAuthorizer
    {
        public function allows(ContentAuthorizationContext $context): bool
        {
            return false;
        }
    });

    $html = Blade::render('<x-content::document :view="$view" :editable="true" />', ['view' => $view]);

    expect($html)
        ->not()->toContain('Hidden text secret')
        ->not()->toContain('Secret Section')
        ->not()->toContain('wire:')
        ->not()->toContain('data-studeo-scope');
});

it('renders bespoke host templates with dot-paths and unkeyed repeatable slots', function (): void {
    $view = buildKitchenSinkDocumentView();

    $html = Blade::render(<<<'BLADE'
<x-content::document :view="$view" class="host-doc">
    <x-content::section key="hero" class="host-hero">
        <x-content::article path="hero.intro" class="host-intro">
            <x-content::slot name="main" class="host-main" />
            <x-content::slot name="actions" class="host-actions" />
        </x-content::article>
    </x-content::section>
    <x-content::section key="pillars">
        @foreach ($view->section('pillars')->visibleArticles() as $pillar)
            <x-content::article :article="$pillar" class="repeatable-pillar">
                <x-content::slot name="default" />
            </x-content::article>
        @endforeach
    </x-content::section>
</x-content::document>
BLADE, ['view' => $view]);

    expect($html)
        ->toContain('class="host-doc"')
        ->toContain('class="host-hero"')
        ->toContain('class="host-intro"')
        ->toContain('class="host-main"')
        ->toContain('class="host-actions"')
        ->toContain('class="repeatable-pillar"')
        ->toContain('Undergraduate')
        ->toContain('Apply Now');
});

it('fails closed on embeds when disabled and delegates to registered views when enabled', function (): void {
    $view = buildKitchenSinkDocumentView();
    $embeds = app(EmbedViewRegistry::class);

    view()->addNamespace('test-embeds', dirname(__DIR__).'/Fixtures/views/embeds');

    config()->set('content.embeds.enabled', false);
    $embeds->register('youtube', 'content-livewire::components.embed');

    // Also test a real inline view via FileViewFinder / View::addLocation if needed:
    $disabledHtml = Blade::render('<x-content::document :view="$view" />', ['view' => $view]);
    expect($disabledHtml)->not->toContain('Overview Video');

    $tempDir = sys_get_temp_dir().'/clw-embed-test-'.uniqid();
    mkdir($tempDir, 0777, true);
    file_put_contents($tempDir.'/youtube.blade.php', '<div data-test-embed="{{ $embed->provider }}">{{ $resolved["title"] ?? "" }}</div>');
    view()->addLocation($tempDir);

    try {
        config()->set('content.embeds.enabled', true);
        $embeds->register('youtube', 'youtube');

        $enabledHtml = Blade::render('<x-content::document :view="$view" />', ['view' => $view]);
        expect($enabledHtml)->toContain('data-test-embed="youtube"')
            ->toContain('Overview Video');

        $customDir = sys_get_temp_dir().'/clw-custom-test-'.uniqid();
        mkdir($customDir, 0777, true);
        file_put_contents($customDir.'/badge.blade.php', '<span data-custom-badge>{{ $block->payload["code"] ?? "" }}</span>');
        view()->addLocation($customDir);

        app(BlockRendererRegistry::class)->register('resource_badge', 'badge');
        $customHtml = Blade::render('<x-content::document :view="$view" />', ['view' => $view]);
        expect($customHtml)->toContain('data-custom-badge')
            ->toContain('CORE');

        @unlink($customDir.'/badge.blade.php');
        @rmdir($customDir);
    } finally {
        @unlink($tempDir.'/youtube.blade.php');
        @rmdir($tempDir);
    }
});

it('supports custom component_prefix configuration', function (): void {
    config()->set('content-livewire.component_prefix', 'cms');
    app()->register(ContentLivewireServiceProvider::class, true);
    app('blade.compiler')->componentNamespace('Studeo\\ContentLivewire\\Support\\Components', 'cms');
    app('blade.compiler')->anonymousComponentPath(dirname(__DIR__, 2).'/resources/views/components', 'cms');

    $view = buildKitchenSinkDocumentView();
    $html = Blade::render('<x-cms::document :view="$view" />', ['view' => $view]);

    expect($html)->toContain('data-content-section="hero"');
});
