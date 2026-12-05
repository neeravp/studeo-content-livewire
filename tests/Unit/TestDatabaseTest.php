<?php

declare(strict_types=1);

use Studeo\ContentLivewire\Tests\Support\TestDatabase;

/**
 * @param  array<string, ?string>  $overrides
 */
function withContentLivewireTestDbEnv(array $overrides, callable $callback): mixed
{
    $keys = ['DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'];
    $previous = [];

    foreach ($keys as $key) {
        $previous[$key] = getenv($key);
    }

    foreach ($overrides as $key => $value) {
        if ($value === null) {
            putenv($key);
        } else {
            putenv("{$key}={$value}");
        }
    }

    try {
        return $callback();
    } finally {
        foreach ($previous as $key => $value) {
            if ($value === false) {
                putenv($key);
            } else {
                putenv("{$key}={$value}");
            }
        }
    }
}

it('refuses non-local database hosts', function (string $host): void {
    expect(fn () => TestDatabase::assertSafe($host, 'content_livewire_test'))
        ->toThrow(RuntimeException::class, 'localhost');
})->with([
    'remote ipv4' => ['10.0.0.5'],
    'production hostname' => ['db.example.com'],
    'wildcard bind' => ['0.0.0.0'],
]);

it('refuses database names that do not end with _test', function (string $database): void {
    expect(fn () => TestDatabase::assertSafe('127.0.0.1', $database))
        ->toThrow(RuntimeException::class, '_test');
})->with([
    'bare name' => ['content_livewire'],
    'production name' => ['content_livewire_production'],
    'suffix substring only' => ['content_livewire_testing'],
    'empty name' => [''],
]);

it('builds pgsql and mysql connection arrays from env and refuses sqlite', function (): void {
    $pgsql = withContentLivewireTestDbEnv([
        'DB_CONNECTION' => 'pgsql',
        'DB_HOST' => null,
        'DB_PORT' => null,
        'DB_DATABASE' => null,
        'DB_USERNAME' => null,
        'DB_PASSWORD' => null,
    ], static fn (): array => TestDatabase::connection());

    expect($pgsql['driver'])->toBe('pgsql')
        ->and($pgsql['host'])->toBe('127.0.0.1')
        ->and($pgsql['port'])->toBe(5432)
        ->and($pgsql['database'])->toBe('content_livewire_test')
        ->and($pgsql['username'])->toBe('postgres');

    $mysql = withContentLivewireTestDbEnv([
        'DB_CONNECTION' => 'mysql',
        'DB_HOST' => null,
        'DB_PORT' => null,
        'DB_DATABASE' => null,
        'DB_USERNAME' => null,
        'DB_PASSWORD' => null,
    ], static fn (): array => TestDatabase::connection());

    expect($mysql['driver'])->toBe('mysql')
        ->and($mysql['host'])->toBe('127.0.0.1')
        ->and($mysql['port'])->toBe(3306)
        ->and($mysql['database'])->toBe('content_livewire_test')
        ->and($mysql['username'])->toBe('root');

    expect(fn () => withContentLivewireTestDbEnv(
        ['DB_CONNECTION' => 'sqlite'],
        static fn (): string => TestDatabase::driver(),
    ))->toThrow(RuntimeException::class, 'pgsql or mysql');
});
