<?php

declare(strict_types=1);

namespace Studeo\ContentLivewire\Tests\Support;

use BackedEnum;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;
use RuntimeException;
use Studeo\ContentLivewire\ContentLivewireServiceProvider;
use Studeo\ContentLivewire\Gallery\ComponentCatalog;

final class DocsInspector
{
    public static function packageRoot(): string
    {
        return dirname(__DIR__, 2);
    }

    /**
     * @return list<list<string>>
     */
    public static function parseTableRegion(string $document, string $region): array
    {
        $lines = self::regionLines($document, $region);
        $rows = [];

        foreach ($lines as $rawLine) {
            $parsed = self::parseTableRow($rawLine);

            if ($parsed !== null) {
                $rows[] = $parsed;
            }
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    public static function extractContentsRegion(string $document): array
    {
        $lines = self::regionLines($document, 'contents');

        return array_values(array_filter(
            array_map(static fn (string $line): string => trim($line, "\r\n"), $lines),
            static fn (string $line): bool => $line !== '',
        ));
    }

    /**
     * @return list<string>
     */
    public static function headingAnchors(string $markdown): array
    {
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $markdown));
        $anchors = [];
        $seen = [];
        $inFence = false;

        foreach ($lines as $line) {
            $trimmed = ltrim($line);

            if (str_starts_with($trimmed, '```') || str_starts_with($trimmed, '~~~')) {
                $inFence = ! $inFence;

                continue;
            }

            if ($inFence || preg_match('/^#{2,6}\s+(.+?)\s*$/', $line, $matches) !== 1) {
                continue;
            }

            $heading = preg_replace('/\[([^\]]+)\]\([^)]+\)/', '$1', $matches[1]) ?? $matches[1];
            $heading = str_replace('`', '', $heading);
            $lowered = mb_strtolower($heading);
            $cleaned = preg_replace('/[^\p{L}\p{N} _-]/u', '', $lowered) ?? $lowered;
            $slug = str_replace(' ', '-', $cleaned);

            $count = $seen[$slug] ?? 0;
            $seen[$slug] = $count + 1;
            $anchors[] = $count === 0 ? $slug : "{$slug}-{$count}";
        }

        return $anchors;
    }

    /**
     * @return list<list<string>>
     */
    public static function configFacts(): array
    {
        $root = self::packageRoot();
        /** @var array<string, mixed> $config */
        $config = require "{$root}/config/content-livewire.php";

        return self::flattenConfig($config);
    }

    /**
     * @return list<list<string>>
     */
    public static function componentFacts(): array
    {
        return array_map(
            static fn (array $row): array => [$row['key'], $row['tag'], $row['group'], $row['status']],
            ComponentCatalog::all(),
        );
    }

    /**
     * @return list<list<string>>
     */
    public static function commandFacts(): array
    {
        $root = self::packageRoot();
        $files = glob("{$root}/Console/*.php") ?: [];
        sort($files, SORT_STRING);
        $rows = [];

        foreach ($files as $file) {
            $class = 'Studeo\\ContentLivewire\\Console\\'.basename($file, '.php');

            if (! class_exists($class)) {
                continue;
            }

            $defaults = (new ReflectionClass($class))->getDefaultProperties();
            $signature = $defaults['signature'] ?? '';
            $description = $defaults['description'] ?? '';
            $rows[] = [
                is_string($signature) ? $signature : '',
                is_string($description) ? $description : '',
            ];
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    public static function commandNames(): array
    {
        $names = array_map(
            static fn (array $row): string => explode(' ', trim($row[0]))[0],
            self::commandFacts(),
        );

        sort($names, SORT_STRING);

        return $names;
    }

    /**
     * @return list<string>
     */
    public static function registeredPublishTags(): array
    {
        $root = self::packageRoot();
        $previousContainer = Container::getInstance();
        $previousPublishes = ServiceProvider::$publishes;
        $previousPublishGroups = ServiceProvider::$publishGroups;

        $app = new Application($root);
        $app->instance('config', new Repository([]));
        $app->instance('env', 'production');
        Container::setInstance($app);

        try {
            ServiceProvider::$publishes = [];
            ServiceProvider::$publishGroups = [];
            $provider = new ContentLivewireServiceProvider($app);
            $provider->register();
            $provider->boot();
            $tags = [];

            foreach (ServiceProvider::publishableGroups() as $group) {
                if (is_string($group) && ServiceProvider::pathsToPublish(ContentLivewireServiceProvider::class, $group) !== []) {
                    $tags[] = $group;
                }
            }

            sort($tags, SORT_STRING);

            return $tags;
        } finally {
            Container::setInstance($previousContainer);
            ServiceProvider::$publishes = $previousPublishes;
            ServiceProvider::$publishGroups = $previousPublishGroups;
        }
    }

    /**
     * @param  array<string, mixed>  $values
     * @return list<list<string>>
     */
    private static function flattenConfig(array $values, string $prefix = ''): array
    {
        $rows = [];

        foreach ($values as $key => $value) {
            $name = $prefix.$key;

            if (is_array($value) && $value !== [] && ! array_is_list($value)) {
                /** @var array<string, mixed> $value */
                array_push($rows, ...self::flattenConfig($value, "{$name}."));

                continue;
            }

            $rows[] = [$name, get_debug_type($value), self::formatDefault($value)];
        }

        return $rows;
    }

    private static function formatDefault(mixed $value): string
    {
        return match (true) {
            $value === null => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_int($value), is_float($value) => (string) $value,
            is_string($value) => "'{$value}'",
            $value instanceof BackedEnum => (new ReflectionClass($value))->getShortName().'::'.$value->name,
            is_array($value) => '['.implode(', ', array_map(self::formatDefault(...), $value)).']',
            default => get_debug_type($value),
        };
    }

    /**
     * @return list<string>
     */
    private static function regionLines(string $document, string $region): array
    {
        $path = self::packageRoot().'/'.$document;
        $content = file_get_contents($path);

        if ($content === false) {
            throw new RuntimeException("Could not read {$document}");
        }

        $openMarker = "<!-- generated:{$region} -->";
        $closeMarker = "<!-- /generated:{$region} -->";
        $lines = explode("\n", $content);
        $openIndexes = self::markerIndexes($lines, $openMarker);
        $closeIndexes = self::markerIndexes($lines, $closeMarker);

        if (count($openIndexes) !== 1 || count($closeIndexes) !== 1 || $closeIndexes[0] <= $openIndexes[0]) {
            throw new RuntimeException("Region {$region} marker missing or malformed in {$document}");
        }

        return array_slice($lines, $openIndexes[0] + 1, $closeIndexes[0] - $openIndexes[0] - 1);
    }

    /**
     * @param  list<string>  $lines
     * @return list<int>
     */
    private static function markerIndexes(array $lines, string $marker): array
    {
        $indexes = [];

        foreach ($lines as $index => $line) {
            if (trim($line, "\r") === $marker) {
                $indexes[] = $index;
            }
        }

        return $indexes;
    }

    /**
     * @return list<string>|null
     */
    private static function parseTableRow(string $rawLine): ?array
    {
        $trimmed = trim($rawLine, " \t\r\n");

        if (! str_starts_with($trimmed, '|')) {
            return null;
        }

        $inner = substr($trimmed, 1);

        if (str_ends_with($inner, '|') && ! str_ends_with($inner, '\|')) {
            $inner = substr($inner, 0, -1);
        }

        $rawCells = preg_split('/(?<!\\\\)\|/', $inner);

        if ($rawCells === false) {
            return null;
        }

        $cells = array_map(static function (string $rawCell): string {
            $cell = trim($rawCell);

            if (str_starts_with($cell, '`') && str_ends_with($cell, '`') && strlen($cell) >= 2) {
                $cell = substr($cell, 1, -1);
            }

            return str_replace('\|', '|', $cell);
        }, $rawCells);

        foreach ($cells as $cell) {
            if (trim($cell, '-:') !== '') {
                return $cells;
            }
        }

        return null;
    }
}
