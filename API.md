# API

Public surface of `studeo/content-livewire` under namespace `Studeo\ContentLivewire\`.

<!-- generated:contents -->
- [Public classes](#public-classes)
- [Commands](#commands)
- [Views and styling extension points](#views-and-styling-extension-points)
<!-- /generated:contents -->

## Public classes

| Class | Purpose |
| --- | --- |
| `Studeo\ContentLivewire\ContentLivewireServiceProvider` | Merges config, loads views and translations, registers scoped context and singleton registries, registers the anonymous and class-based Blade component prefix, publishes `content-livewire-config`, registers `content-livewire:install`, and loads `local`/`testing` gallery routes. |
| `Studeo\ContentLivewire\Support\SectionPolicy` | Immutable per-section capability and repeatable-article policy resolved from blueprints. |
| `Studeo\ContentLivewire\Support\SectionPolicyResolver` | Resolves per-section capabilities, repeatable bounds, and actor abilities from `Studeo\Content\Services\BlueprintRegistry` and `Studeo\Content\Contracts\ContentAuthorizer`. |
| `Studeo\ContentLivewire\Support\ContentRenderContext` | Request-scoped context stack tracking active `Studeo\Content\DocumentView`, section, article, and slot block resolution. |
| `Studeo\ContentLivewire\Support\DocumentFrame` | Immutable render context frame for an active document view and resolved editor permissions. |
| `Studeo\ContentLivewire\Support\BlockRendererRegistry` | Registry mapping custom block types to host Blade views and optional edit-mode views. |
| `Studeo\ContentLivewire\Support\EmbedViewRegistry` | Registry mapping allowlisted embed providers to host Blade views, failing closed when embeds are disabled. |
| `Studeo\ContentLivewire\Support\ContentMarkup` | Safe URL, focal `object-position`, lightbox ID, and list variant helpers for public Blade renderers. |
| `Studeo\ContentLivewire\Support\ContentMutationService` | Fail-closed wrapper around core draft lifecycle, block update, and preset-bounded media upload Actions. |
| `Studeo\ContentLivewire\Support\MediaUploadPolicy` | Resolves per-preset `max_bytes`, `max_kb`, and accepted MIME types from `Studeo\Content\Contracts\ContentMediaResolver::requirements()` with `content-livewire.upload_max_kb` and `image/*` fallbacks. |
| `Studeo\ContentLivewire\Support\DraftTargetGuard` | Verifies mutation targets belong to an active draft document and expected document scope. |
| `Studeo\ContentLivewire\Support\ListItemMutationService` | Nested list item CRUD, sibling reorder, and max-depth-bounded indent/outdent collaborator. |
| `Studeo\ContentLivewire\Support\BlockStateReader` | Resolves scalar/array block snapshots and per-section editability without leaking core DTOs into Livewire state. |
| `Studeo\ContentLivewire\Support\InspectorFormMapper` | Maps block view data to plain inspector form arrays and clamps focal coordinates. |
| `Studeo\ContentLivewire\Support\BlueprintInspectorPolicy` | Resolves blueprint editable field and list-item field allowlists via `Studeo\Content\Services\BlueprintFieldPolicyResolver` and filters inspector mutation payloads. |
| `Studeo\ContentLivewire\Support\BlockInspectorCoordinator` | Coordinates inspector open/save persistence, preset-constrained file uploads, staged-upload feedback, and flat list tree serialization. |
| `Studeo\ContentLivewire\Support\SectionArticleMutationService` | Fail-closed wrapper around core section and article creation, update, repeatable stamping, reorder, and delete Actions. |
| `Studeo\ContentLivewire\Support\BlockStructureMutationService` | Fail-closed wrapper around structural block creation, visibility toggles, slot reordering, deletion, and section `allowedBlockTypes` filtering. |
| `Studeo\ContentLivewire\Support\StructuralFormMapper` | Pure scalar form and preset option mapper for section and article structural inspectors. |
| `Studeo\ContentLivewire\Support\StructuralRowBuilder` | Builds scalar-only section, article, and slot row structures for Livewire structural components. |
| `Studeo\ContentLivewire\Support\StructuralStateReader` | Reads fresh `Studeo\Content\DocumentView` snapshots into scalar structural trees, inspector forms, and move orders. |
| `Studeo\ContentLivewire\Livewire\DocumentCanvas` | Live-morphing full-document Livewire canvas for drop-in dual-mode structural authoring. |
| `Studeo\ContentLivewire\Livewire\DraftToolbar` | Livewire toolbar for Start Draft, Preview toggle, and confirmed Publish/Discard transitions. |
| `Studeo\ContentLivewire\Livewire\InlineTextEditor` | Livewire inline click-to-edit component for plain, markdown, and sanitized HTML text blocks. |
| `Studeo\ContentLivewire\Livewire\BlockLiveFrame` | Livewire edit-mode block wrapper dispatching inspector open triggers and refreshing after saves. |
| `Studeo\ContentLivewire\Livewire\BlockInspectorDrawer` | Contextual Livewire inspector drawer for image upload/focal picker with upload error surfacing and staged-upload confirmation, nested list items, CTA, embeds, and custom block editors. |
| `Studeo\ContentLivewire\Livewire\StructuralInspectorDrawer` | Slide-over Livewire drawer editing section and article metadata, layout/variant presets, and visibility. |
| `Studeo\ContentLivewire\Livewire\StructuralActionBar` | Livewire structural bar mounted inside bespoke host Blade templates in edit mode. |
| `Studeo\ContentLivewire\Support\Components\Document` | Class-based root `<x-content::document>` Blade component establishing `ContentRenderContext` before slot evaluation. |
| `Studeo\ContentLivewire\Support\Components\Section` | Class-based `<x-content::section>` Blade component pushing section context and suppressing hidden sections publicly. |
| `Studeo\ContentLivewire\Support\Components\Article` | Class-based `<x-content::article>` Blade component pushing article context for enclosing slot resolution. |
| `Studeo\ContentLivewire\Console\InstallCommand` | Non-destructive `content-livewire:install` Artisan setup guide. |
| `Studeo\ContentLivewire\Install\HostAssets` | Read-only host asset inspector for Vite, CSS, JS, Tailwind CSS 4, and Alpine checks. |
| `Studeo\ContentLivewire\Install\HostFile` | Read-only descriptor checking required lines in a host asset file. |
| `Studeo\ContentLivewire\Gallery\ComponentCatalog` | Canonical catalog of dual-mode Content Blade primitives. |
| `Studeo\ContentLivewire\Gallery\ShowcaseCatalog` | Metadata catalog for local/testing archetype showcases. |
| `Studeo\ContentLivewire\Gallery\ShowcaseFixtures` | Deterministic blueprint archetype fixtures (`fluxnrg.landing`, `kjkce.department`, `pmctquest.tracks`). |
| `Studeo\ContentLivewire\Gallery\FreeformShowcaseBuilder` | Deterministic freeform composable document fixture. |
| `Studeo\ContentLivewire\Gallery\GalleryBlueprints` | Registers local/testing repeatable blueprint definitions (`gallery.repeatable`) for gallery editor showcases. |
| `Studeo\ContentLivewire\Gallery\EditorFixtureSeeder` | Seeds and resets deterministic editable SQLite documents (`editorial`, `repeatable`, `freeform`) for the local/testing editor gallery. |
| `Studeo\ContentLivewire\Gallery\GalleryController` | Invokable controller for the `local`/`testing` `/content-livewire-gallery` contract index. |
| `Studeo\ContentLivewire\Gallery\GalleryShowcaseController` | Invokable controller for local/testing archetype showcase routes. |
| `Studeo\ContentLivewire\Gallery\GalleryEditorController` | Invokable controller serving `/content-livewire-gallery/editor/{slug}` with `DocumentView::loadDraftOrPublished()`. |
| `Studeo\ContentLivewire\Gallery\GalleryMediaController` | Invokable controller serving deterministic inline SVG showcase media. |

## Commands

<!-- generated:commands -->
| Command | Description |
| --- | --- |
| `content-livewire:install` | Guide host application setup for the Livewire 4 frontend of studeo/content. |
<!-- /generated:commands -->

## Views and styling extension points

- **Component prefix**: Set `config/content-livewire.php` `'component_prefix'` to customize the anonymous `<x-*::>` Blade component namespace (default `'content'`).
- **Gallery layout**: Set `config/content-livewire.php` `'layout'` to customize the layout used by the local/testing gallery.
- **CSS variables**: Override optional `--content-*` CSS custom properties (`--content-surface`, `--content-surface-subtle`, `--content-border`, `--content-text`, `--content-muted`, `--content-accent`, `--content-accent-foreground`, `--content-danger`, `--content-success`, `--content-warning`, `--content-radius-control`, `--content-radius-container`, `--content-font-mono`).
- **Translations**: Override language lines under `lang/vendor/content-livewire/`.
