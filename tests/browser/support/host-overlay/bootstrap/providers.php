<?php

use App\Providers\AppServiceProvider;
use Livewire\LivewireServiceProvider;
use Studeo\BladeUi\BladeUiServiceProvider;
use Studeo\Content\ContentServiceProvider;
use Studeo\ContentLivewire\ContentLivewireServiceProvider;
use Studeo\Images\ImagesServiceProvider;

return [
    LivewireServiceProvider::class,
    ImagesServiceProvider::class,
    ContentServiceProvider::class,
    BladeUiServiceProvider::class,
    ContentLivewireServiceProvider::class,
    AppServiceProvider::class,
];
