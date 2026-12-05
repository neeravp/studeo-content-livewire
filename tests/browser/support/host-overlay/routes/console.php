<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('content:harness-ready', function (): void {
    $this->info('Harness ready');
});
