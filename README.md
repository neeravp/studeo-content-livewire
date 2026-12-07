# Studeo Content Livewire

Livewire 4 dual-mode renderer and visual editor for `studeo/content` built with `studeo/blade-ui` and Tailwind CSS 4.

<!-- generated:contents -->
- [Status](#status)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration and gallery](#configuration-and-gallery)
<!-- /generated:contents -->

## Status

Published for the maintainer's own use and offered as-is under the MIT license. The version line is `0.x`: a minor release may break, so pin a minor constraint in `composer.json`. Issues and pull requests may go unanswered; forks are welcome. Security reports go through the private reporting route in [SECURITY.md](SECURITY.md).

## Requirements

- PHP `^8.4`
- Laravel `^13.0`
- Livewire `^4.4`
- `studeo/content`, `studeo/blade-ui`, `studeo/images`
- Tailwind CSS `^4.0` in the consuming application

## Installation

Install the package via Composer (mutually exclusive with `studeo/content-inertia-vue`):

```bash
composer require studeo/content-livewire
```

Run the core Content installer if not already configured, then run the non-destructive frontend guide command:

```bash
php artisan content:install --frontend=livewire
php artisan content-livewire:install
```

Optionally publish `config/content-livewire.php`:

```bash
php artisan vendor:publish --tag=content-livewire-config
```

Add the CSS and JS imports recommended by `content-livewire:install` to your host Vite entries (`resources/css/app.css` and `resources/js/app.js`), bind `Studeo\Content\Contracts\ContentAuthorizer` and `Studeo\Content\Contracts\ContentActorResolver` in your application service provider, and build assets with `npm run build`.

## Configuration and gallery

`config/content-livewire.php` exposes `component_prefix`, `layout`, `upload_max_kb`, `embeds`, `custom_blocks`, and `presets`.

In `local` and `testing` environments, visit `/content-livewire-gallery` to inspect the dual-mode component catalog (`Studeo\ContentLivewire\Gallery\ComponentCatalog`), public showcases, and `/content-livewire-gallery/editor/{slug}` edit-mode showcases (`editorial`, `repeatable`, `freeform`) with `--studeo-*` token integration.
