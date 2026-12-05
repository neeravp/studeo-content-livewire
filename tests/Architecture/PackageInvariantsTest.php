<?php

declare(strict_types=1);

use Studeo\Content\Support\InputData;
use Studeo\Content\Support\OutputData;
use Studeo\ContentLivewire\Tests\Support\PackageInspector;

/**
 * @return list<string>
 */
function extractContentLivewirePropertyTypeNames(?ReflectionType $type): array
{
    if ($type instanceof ReflectionNamedType) {
        return [$type->getName()];
    }

    if ($type instanceof ReflectionUnionType || $type instanceof ReflectionIntersectionType) {
        $names = [];

        foreach ($type->getTypes() as $member) {
            array_push($names, ...extractContentLivewirePropertyTypeNames($member));
        }

        return $names;
    }

    return [];
}

it('keeps the package namespace flat and free of host model, Inertia, Seo, or Content::ignoreRoutes()', function (): void {
    $root = PackageInspector::packageRoot();
    $composer = json_decode((string) file_get_contents("{$root}/composer.json"), true, flags: JSON_THROW_ON_ERROR);
    $namespace = array_key_first($composer['autoload']['psr-4'] ?? []);
    $files = PackageInspector::sourceFiles(
        ['Console', 'Gallery', 'Http', 'Install', 'Livewire', 'Support'],
        ['ContentLivewireServiceProvider.php'],
    );

    $violations = [];

    foreach ($files as $file) {
        $content = (string) file_get_contents("{$root}/{$file}");
        $references = PackageInspector::referencedClassNames($content);

        if (! is_string($namespace)) {
            $violations[] = "{$file} has no package namespace";
        } elseif (preg_match('/^namespace\s+([^;]+);/m', $content, $match) !== 1) {
            $violations[] = "{$file} has no namespace";
        } elseif (! str_starts_with(trim($match[1]), rtrim($namespace, '\\'))) {
            $violations[] = "{$file} escapes the package namespace";
        }

        foreach ($references as $reference) {
            if (
                str_starts_with($reference, 'App\\')
                || $reference === 'Illuminate\\Foundation\\Auth\\User'
                || str_starts_with($reference, 'Inertia\\')
                || str_starts_with($reference, 'Studeo\\Seo\\')
            ) {
                $violations[] = "{$file} imports forbidden type {$reference}";
            }
        }

        if (str_contains($content, 'ignoreRoutes(')) {
            $violations[] = "{$file} calls Content::ignoreRoutes()";
        }
    }

    expect($violations)->toBe([]);
});

it('declares concrete classes as final and forbids raw static I/O calls', function (): void {
    $root = PackageInspector::packageRoot();
    $files = PackageInspector::sourceFiles(
        ['Console', 'Gallery', 'Http', 'Install', 'Livewire', 'Support'],
        ['ContentLivewireServiceProvider.php'],
    );
    $forbiddenFunctions = [
        'file', 'file_exists', 'file_get_contents', 'file_put_contents', 'fopen', 'fwrite',
        'fread', 'unlink', 'rmdir', 'mkdir', 'rename', 'copy', 'chmod', 'glob', 'scandir',
        'is_file', 'is_dir', 'exec', 'shell_exec', 'system', 'passthru', 'proc_open',
        'popen', 'dd', 'dump', 'var_dump', 'print_r', 'die', 'exit', 'echo', 'print',
    ];
    $forbiddenFacades = [
        'Illuminate\\Support\\Facades\\File',
        'Illuminate\\Support\\Facades\\Storage',
        'Illuminate\\Support\\Facades\\Http',
        'Illuminate\\Support\\Facades\\Process',
    ];

    $violations = [];

    foreach ($files as $file) {
        $content = (string) file_get_contents("{$root}/{$file}");
        $className = PackageInspector::classNameFromSource($content);

        if ($className !== null && class_exists($className)) {
            $reflection = new ReflectionClass($className);

            if (! $reflection->isAbstract() && ! $reflection->isFinal()) {
                $violations[] = "{$className} in {$file} must be final";
            }
        }

        foreach (array_intersect(PackageInspector::standaloneFunctionCalls($content), $forbiddenFunctions) as $call) {
            $violations[] = "{$file} calls forbidden raw helper {$call}()";
        }

        if ($file !== 'Console/InstallCommand.php') {
            foreach (array_intersect(PackageInspector::referencedClassNames($content), $forbiddenFacades) as $facade) {
                $violations[] = "{$file} uses static I/O facade {$facade}";
            }
        }
    }

    expect($violations)->toBe([]);
});

it('maintains tracked-file hygiene and CSP-safe compiled JS without bundled Alpine', function (): void {
    $root = PackageInspector::packageRoot();
    $tracked = PackageInspector::trackedFiles($root);

    $allowedRootFiles = [
        '.gitignore', 'API.md', 'CHANGELOG.md', 'CONTRIBUTING.md', 'ContentLivewireServiceProvider.php',
        'DESIGN.md', 'LICENSE', 'README.md', 'SECURITY.md', 'SPEC.md',
        'check.php', 'composer.json', 'package-lock.json', 'package.json', 'phpstan.neon.dist',
        'phpunit.mysql.xml.dist', 'phpunit.xml.dist', 'pint.json', 'playwright.config.mjs',
        'tsconfig.json', 'vite.config.ts',
    ];
    $allowedRootDirs = [
        '.github', 'Console', 'Gallery', 'Http', 'Install', 'Livewire',
        'Support', 'config', 'dist', 'resources', 'routes', 'tests',
    ];

    $violations = [];

    foreach ($tracked as $path) {
        $parts = explode('/', $path);
        $topLevel = $parts[0];

        if (count($parts) === 1 && ! in_array($topLevel, $allowedRootFiles, true)) {
            $violations[] = "Unexpected root file: {$path}";
        } elseif (count($parts) > 1 && ! in_array($topLevel, $allowedRootDirs, true)) {
            $violations[] = "Unexpected top-level directory: {$path}";
        }
    }

    $distJs = "{$root}/dist/content-livewire.js";

    expect($violations)->toBeEmpty()
        ->and(file_exists($distJs))->toBeTrue()
        ->and((string) file_get_contents($distJs))->not->toContain('alpinejs');
});

it('forbids DTO types in public properties of Livewire classes', function (): void {
    $root = PackageInspector::packageRoot();
    $files = PackageInspector::sourceFiles(['Livewire']);
    $violations = [];

    foreach ($files as $file) {
        $content = (string) file_get_contents("{$root}/{$file}");
        $className = PackageInspector::classNameFromSource($content);

        if ($className === null || ! class_exists($className)) {
            continue;
        }

        $reflection = new ReflectionClass($className);

        foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->isStatic()) {
                continue;
            }

            foreach (extractContentLivewirePropertyTypeNames($property->getType()) as $typeName) {
                if (
                    is_a($typeName, InputData::class, true)
                    || is_a($typeName, OutputData::class, true)
                    || str_starts_with($typeName, 'Studeo\\Content\\Data\\')
                ) {
                    $violations[] = "{$className}::\${$property->getName()} holds forbidden DTO type {$typeName}";
                }
            }
        }
    }

    expect($violations)->toBe([]);
});
