<?php

declare(strict_types=1);

use Illuminate\Config\Repository;
use Illuminate\Console\Application as ConsoleApplication;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Events\EventServiceProvider;
use Illuminate\Filesystem\FilesystemServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Studeo\ContentLivewire\ContentLivewireServiceProvider;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\ConsoleOutput;

$packageRoot = dirname(__DIR__, 3);
require $packageRoot.'/vendor/autoload.php';

$args = array_slice($_SERVER['argv'] ?? [], 1);

if (count($args) < 1) {
    fwrite(STDERR, "Usage: install-runner.php <targetBaseDir> [artisan args...]\n");
    exit(2);
}

$targetBaseDir = $args[0];
$artisanArgs = array_values(array_map(strval(...), array_slice($args, 1)));

$app = new Application($targetBaseDir);
$app->instance('config', new Repository([]));
$app->instance('env', 'local');
$app->instance('request', Request::create('http://localhost'));
Container::setInstance($app);
Facade::setFacadeApplication($app);
$app->register(FilesystemServiceProvider::class);
$app->register(EventServiceProvider::class);
$app->register(ContentLivewireServiceProvider::class);
$app->boot();

/** @var Dispatcher $events */
$events = $app->make('events');
$console = new ConsoleApplication($app, $events, $app->version());
$exitCode = $console->run(
    new ArgvInput(['artisan', 'content-livewire:install', ...$artisanArgs]),
    new ConsoleOutput,
);

exit($exitCode);
