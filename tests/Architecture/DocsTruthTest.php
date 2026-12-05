<?php

declare(strict_types=1);

use Studeo\ContentLivewire\Tests\Support\DocsInspector;
use Studeo\ContentLivewire\Tests\Support\PackageInspector;

it('keeps well-formed generated contents regions in README and API with valid heading anchors', function (): void {
    $root = PackageInspector::packageRoot();

    foreach (['README.md', 'API.md'] as $document) {
        $markdown = (string) file_get_contents("{$root}/{$document}");
        $lines = DocsInspector::extractContentsRegion($document);
        $anchors = DocsInspector::headingAnchors($markdown);

        expect($lines)->not->toBeEmpty();

        foreach ($lines as $line) {
            expect(preg_match('/^\s*- \[[^\]]+\]\(#([a-z0-9-]+)\)$/', $line, $match))->toBe(1)
                ->and($anchors)->toContain($match[1] ?? '');
        }
    }
});

it('matches the generated components and config-keys regions in SPEC', function (): void {
    expect(DocsInspector::parseTableRegion('SPEC.md', 'components'))
        ->toBe([['Component', 'Tag', 'Group', 'Status'], ...DocsInspector::componentFacts()])
        ->and(DocsInspector::parseTableRegion('SPEC.md', 'config-keys'))
        ->toBe([['Config Key', 'Type', 'Default'], ...DocsInspector::configFacts()]);
});

it('matches the generated commands region in API against Console commands', function (): void {
    expect(DocsInspector::parseTableRegion('API.md', 'commands'))
        ->toBe([['Command', 'Description'], ...DocsInspector::commandFacts()]);
});

it('references only loadable Studeo types in public documentation', function (): void {
    $root = PackageInspector::packageRoot();
    $documents = ['README.md', 'API.md', 'SPEC.md', 'DESIGN.md'];
    $found = [];

    foreach ($documents as $document) {
        $content = (string) file_get_contents("{$root}/{$document}");

        if (preg_match_all('/Studeo(?:\\\\{1,2}[A-Za-z_][A-Za-z0-9_]*)+(?:\\\\{1,2})?/', $content, $matches) > 0) {
            foreach ($matches[0] as $raw) {
                $normalized = str_replace('\\\\', '\\', $raw);

                if (! str_ends_with($normalized, '\\')) {
                    $found[] = $normalized;
                }
            }
        }
    }

    $unique = array_values(array_unique($found));
    $missing = array_values(array_filter(
        $unique,
        static fn (string $fqcn): bool => ! class_exists($fqcn) && ! interface_exists($fqcn) && ! enum_exists($fqcn),
    ));

    expect($unique)->not->toBeEmpty()
        ->and($missing)->toBe([]);
});

it('documents every registered publish tag and Artisan command across README, API and SPEC', function (): void {
    $root = PackageInspector::packageRoot();
    $publishTags = DocsInspector::registeredPublishTags();
    $commands = DocsInspector::commandNames();

    expect($publishTags)->not->toBeEmpty()
        ->and($commands)->not->toBeEmpty();

    foreach (['README.md', 'API.md', 'SPEC.md'] as $document) {
        $content = (string) file_get_contents("{$root}/{$document}");

        foreach ($publishTags as $tag) {
            expect($content)->toContain($tag);
        }

        foreach ($commands as $command) {
            expect($content)->toContain($command);
        }
    }
});

it('keeps repository metadata aligned with composer.json, CI workflow, and private-path hygiene', function (): void {
    $root = PackageInspector::packageRoot();
    /** @var array{license: string, require: array<string, string>, scripts: array<string, mixed>} $composer */
    $composer = json_decode((string) file_get_contents("{$root}/composer.json"), true, flags: JSON_THROW_ON_ERROR);
    $firstLicenseLine = strtok((string) file_get_contents("{$root}/LICENSE"), "\n");
    $workflow = (string) file_get_contents("{$root}/.github/workflows/tests.yml");

    foreach (['phpunit.xml.dist', 'phpunit.mysql.xml.dist'] as $configFile) {
        $xml = simplexml_load_file("{$root}/{$configFile}");
        $ports = $xml === false ? [] : ($xml->xpath('//env[@name="DB_PORT"]/@value') ?: []);
        $port = (string) ($ports[0] ?? '');

        expect($ports)->toHaveCount(1)
            ->and(preg_match("/-\s*'?{$port}:{$port}'?/", $workflow))->toBe(1);
    }

    $documents = ['README.md', 'DESIGN.md', 'SPEC.md', 'API.md', 'CHANGELOG.md', 'CONTRIBUTING.md', 'SECURITY.md'];
    $forbidden = ['.ai/', 'dev/agent', 'dev/reviewer', 'AGENTS.md', '/Users/', 'C:\\Users\\', '<!-- TODO(docs):'];
    $violations = [];

    foreach ($documents as $document) {
        $content = (string) file_get_contents("{$root}/{$document}");

        foreach ($forbidden as $pattern) {
            if (str_contains($content, $pattern)) {
                $violations[] = "{$document} contains forbidden private pattern {$pattern}";
            }
        }
    }

    expect($firstLicenseLine)->toBe('MIT License')
        ->and($composer['require']['php'])->toBe('^8.4')
        ->and($workflow)->toContain("php: ['8.4', '8.5']")
        ->and($workflow)->toContain('vendor/bin/pint --test')
        ->and($workflow)->toContain('vendor/bin/phpstan analyse')
        ->and($workflow)->toContain('vendor/bin/check')
        ->and($workflow)->toContain('npm run test:browser')
        ->and($violations)->toBeEmpty();
});
