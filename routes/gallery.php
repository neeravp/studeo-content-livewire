<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studeo\ContentLivewire\Gallery\GalleryController;
use Studeo\ContentLivewire\Gallery\GalleryEditorController;
use Studeo\ContentLivewire\Gallery\GalleryMediaController;
use Studeo\ContentLivewire\Gallery\GalleryShowcaseController;

Route::middleware('web')
    ->prefix('content-livewire-gallery')
    ->group(function (): void {
        Route::get('/', GalleryController::class)
            ->name('content-livewire-gallery.index');

        Route::get('/media/{slug}.svg', GalleryMediaController::class)
            ->whereIn('slug', ['solar', 'lab', 'pillar'])
            ->name('content-livewire-gallery.media');

        Route::get('/editor/{slug}', GalleryEditorController::class)
            ->whereIn('slug', ['editorial', 'repeatable', 'freeform'])
            ->name('content-livewire-gallery.editor');

        Route::get('/{archetype}', GalleryShowcaseController::class)
            ->whereIn('archetype', ['fluxnrg', 'kjkce', 'pmctquest', 'freeform'])
            ->name('content-livewire-gallery.showcase');
    });
