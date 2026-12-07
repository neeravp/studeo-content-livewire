# Specification

Observable behaviour of `studeo/content-livewire`.

## Components

Dual-mode Blade components are exposed under the configured `component_prefix` (default `<x-content::*>`), while internal views, translations, and Livewire aliases stay under `content-livewire::*` and `content-livewire.*`.

<!-- generated:components -->
| Component | Tag | Group | Status |
| --- | --- | --- | --- |
| `document` | `<x-content::document>` | Hierarchy | provided |
| `section` | `<x-content::section>` | Hierarchy | provided |
| `article` | `<x-content::article>` | Hierarchy | provided |
| `slot` | `<x-content::slot>` | Hierarchy | provided |
| `block` | `<x-content::block>` | Hierarchy | provided |
| `text` | `<x-content::text>` | Core Block | provided |
| `list` | `<x-content::list>` | Core Block | provided |
| `image` | `<x-content::image>` | Core Block | provided |
| `cta` | `<x-content::cta>` | Core Block | provided |
| `embed` | `<x-content::embed>` | Core Block | provided |
<!-- /generated:components -->

## Public rendering semantics

- Public mode emits semantic HTML (`<section>`, `<article>`, `<figure>`, `<dialog>`, `<ul>`, `<ol>`, `<dl>`, `<details>`, `<a>`) with zero Livewire attributes (`wire:*`), zero `contenteditable`, and zero editor overlays.
- Edit-mode entry on `<x-content::document :editable="true">` fails closed when no actor is resolved via `Studeo\Content\Contracts\ContentActorResolver` or `Studeo\Content\Contracts\ContentAuthorizer` denies `ContentAbility::DocumentViewDraft`.
- Hidden sections, articles, and blocks (`is_visible === false`) and unpopulated image slots (`media === null`) emit nothing publicly.
- `<x-content::slot>` resolves blocks from the active enclosing `Studeo\Content\Data\ArticleData::blocksInSlot()` first (supporting unkeyed repeatable articles) and falls back to dot-path lookup when `article-path` or `path` is passed.
- Image blocks render focal coordinates as `style="object-position: {x}% {y}%"` and optional `lightbox: true` via native `<dialog>` with graceful non-JS link fallback.
- Link targets on CTA and list items pass safe-URL validation; unsafe schemes are suppressed. Embeds fail closed unless `content.embeds.enabled` is `true` and a view is registered in `Studeo\ContentLivewire\Support\EmbedViewRegistry`.

## Edit-mode Livewire workflow & contextual inspector

- Authorized edit mode mounts `Studeo\ContentLivewire\Livewire\DraftToolbar` for Start Draft, Preview toggle, and confirmed Publish/Discard transitions. While viewing a `Published` document with no active draft, `DraftToolbar` displays a read-only cue (`Start a draft to edit this page.`) and edit triggers, block frames, structural bars, and inspector drawers stay suppressed until **Start Draft** creates an editable draft copy.
- When an active draft is open, authorized edit mode mounts `Studeo\ContentLivewire\Livewire\DocumentCanvas` (for empty-slot drop-in `<x-content::document :editable="true" />` morphing) or `Studeo\ContentLivewire\Livewire\StructuralActionBar` (for bespoke host templates), `Studeo\ContentLivewire\Livewire\InlineTextEditor` for inline plain/markdown/HTML editing, `Studeo\ContentLivewire\Livewire\BlockLiveFrame` for edit-mode block chrome, `Studeo\ContentLivewire\Livewire\BlockInspectorDrawer` for contextual block editing, and `Studeo\ContentLivewire\Livewire\StructuralInspectorDrawer` for section/article metadata and visibility editing.
- `BlockInspectorDrawer` supports image uploads via Livewire `WithFileUploads` + `UploadContentMediaAction` whose client (`max-size` / `accept` on `<x-studeo::file-input>`) and server validation limits resolve dynamically from the active image preset via `Studeo\Content\Contracts\ContentMediaResolver::requirements()` (falling back to `upload_max_kb` and `image/*` when no requirements are declared), surfaces Livewire/server upload errors directly on `<x-studeo::file-input>`, and displays staged-upload confirmation cueing **Save changes** once a file is uploaded. For editable block types, the drawer exposes both a compact header **Save** shortcut beside **Close** and the footer **Cancel** / **Save changes** bar. It also supports interactive clamped focal point picking, nested list item CRUD/reorder/indent/outdent bounded by `content.lists.max_depth`, CTA links, allowlisted embeds, and optional host custom block editor views resolved from `Studeo\ContentLivewire\Support\BlockRendererRegistry`. Both `StructuralInspectorDrawer` and `BlockInspectorDrawer` render and submit only the editable fields resolved for the active node via `Studeo\Content\Services\BlueprintFieldPolicyResolver` and `Studeo\ContentLivewire\Support\BlueprintInspectorPolicy` (honoring `content.blueprints.editable_fields` overrides, `restrictFieldsToDeclared()`, and element `editableFields()`).
- Structural authoring across `DocumentCanvas`, `StructuralInspectorDrawer`, and `StructuralActionBar` supports section/article metadata and visibility editing, repeatable article stamping (`StampRepeatableArticleAction`) and deletion strictly bounded by `SectionPolicy` (`minArticles`/`maxArticles`), and freeform section/article/block add, reorder, visibility toggle, and confirmed delete respecting `allowedBlockTypes`, `canToggleVisibility`, `EmbedViewRegistry`, and `presets`, emitting zero editor wrappers or Livewire attributes in public mode. Setting `content-livewire.editor.hide_empty_article_controls` (or `<x-content::document :hide-empty-article-controls="true">`) suppresses structural bars on visible, metadata-empty, fixed structural wrapper articles while preserving bars on metadata-bearing articles, hidden articles, repeatable articles, and reorderable/deletable articles; setting `content-livewire.editor.hide_empty_section_controls` (or `<x-content::document :hide-empty-section-controls="true">`) applies the same suppression to visible, metadata-empty, fixed sections. When `canToggleVisibility` is `false`, `Hide`/`Show` buttons and the visibility switch in `StructuralInspectorDrawer` are omitted, and visible nodes with zero editable fields and zero structural actions omit structural bar chrome.
- Every Livewire component and mutation service enforces fail-closed authorization via `Studeo\Content\Contracts\ContentActorResolver` and `Studeo\Content\Contracts\ContentAuthorizer`, enforces active draft-state and document-scoped target verification via `Studeo\ContentLivewire\Support\DraftTargetGuard`, locks server-owned identity properties (`#[Locked]`), and keeps zero core DTOs in Livewire component properties.

## Installer and gallery

- `content-livewire:install` refuses `production` with a failing exit code, never overwrites existing host files, optionally publishes `content-livewire-config`, inspects host assets via `Studeo\ContentLivewire\Install\HostAssets`, and reports CSS, JS, Tailwind CSS 4, Alpine, CSP, and core binding guidance.
- `/content-livewire-gallery` (`content-livewire-gallery.index`), `/content-livewire-gallery/{archetype}` (`content-livewire-gallery.showcase`), `/content-livewire-gallery/editor/{slug}` (`content-livewire-gallery.editor`), and `/content-livewire-gallery/media/{slug}.svg` (`content-livewire-gallery.media`) are registered strictly in `local` and `testing` environments (returning `404` in `production`), emit `X-Robots-Tag: noindex, nofollow` and `<meta name="robots" content="noindex, nofollow">`, and showcase all canonical primitives, archetype fixtures, and interactive edit-mode flows.

## Configuration

`Studeo\ContentLivewire\ContentLivewireServiceProvider` merges `config/content-livewire.php` and registers the `content-livewire-config` publish tag.

<!-- generated:config-keys -->
| Config Key | Type | Default |
| --- | --- | --- |
| `component_prefix` | `string` | `'content'` |
| `layout` | `string` | `'content-livewire::layouts.gallery'` |
| `upload_max_kb` | `int` | `10240` |
| `editor.hide_empty_article_controls` | `bool` | `false` |
| `editor.hide_empty_section_controls` | `bool` | `false` |
| `embeds` | `array` | `[]` |
| `custom_blocks` | `array` | `[]` |
| `presets.section_variants` | `array` | `[]` |
| `presets.article_layouts` | `array` | `[]` |
| `presets.article_variants` | `array` | `[]` |
| `presets.image_frames` | `array` | `[]` |
| `presets.cta_variants` | `array` | `[]` |
| `presets.list_variants` | `array` | `['bullet', 'numbered', 'key_value', 'accordion', 'cards']` |
<!-- /generated:config-keys -->
