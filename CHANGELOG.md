# Changelog

Breaking and notable changes per release, following [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). While the version is `0.x`, a minor release may break.

## [Unreleased]

## [0.2.0]

- Requires `studeo/content` `^0.2` for per-preset media upload requirements.
- Added `Studeo\ContentLivewire\Support\MediaUploadPolicy` to resolve per-preset image upload byte limits and MIME allowlists via `Studeo\Content\Contracts\ContentMediaResolver::requirements()` (falling back to `content-livewire.upload_max_kb` and `image/*`) and aligned `ContentMutationService::uploadMedia()` and `<x-studeo::file-input>` constraints in `BlockInspectorDrawer`.
- Surfaced Livewire/server upload errors (`mediaUpload` validation bag) directly on `<x-studeo::file-input>` in `inspector-image` and added staged-upload confirmation cueing **Save changes** after `updatedMediaUpload()` updates `preview_url`.
- Added a compact primary **Save** shortcut to the `BlockInspectorDrawer` header beside **Close** for editable block types, keeping the footer **Cancel** / **Save changes** bar intact.

## [0.1.0]

First release: Livewire 4 dual-mode renderer and hybrid visual editor for `studeo/content` built with `studeo/blade-ui`. Provides clean semantic public `<x-content::*>` renderers with native `<dialog>` lightbox, focal positioning, safe URLs, and fail-closed embeds; draft-gated inline text editors and contextual block and structural inspector drawers; `DocumentCanvas` and `StructuralActionBar` for host templates; blueprint-driven editable-field and visibility-toggle filtering; repeatable stamping and freeform authoring; `studeo/images` uploads; `php artisan content-livewire:install`; `/content-livewire-gallery` public and editor showcases; and PostgreSQL, MySQL, and Playwright test support.
