<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Illuminate\Testing\PendingCommand;
use Studeo\ContentLivewire\Install\HostAssets;
use Symfony\Component\Process\Process;

use function Pest\Laravel\artisan;

/**
 * @param  array<string, mixed>  $parameters
 */
function contentLivewireInstallCommand(array $parameters = []): PendingCommand
{
    $command = artisan('content-livewire:install', $parameters);

    if (! $command instanceof PendingCommand) {
        throw new RuntimeException('Expected PendingCommand from artisan(content-livewire:install).');
    }

    return $command;
}

function withTempContentLivewireHostApp(callable $callback): void
{
    $temp = sys_get_temp_dir().'/content-lw-host-'.bin2hex(random_bytes(6));
    mkdir("{$temp}/resources/css", 0777, true);
    mkdir("{$temp}/resources/js", 0777, true);
    mkdir("{$temp}/config", 0777, true);

    try {
        $callback($temp);
    } finally {
        (new Filesystem)->deleteDirectory($temp);
    }
}

it('refuses to run in production environment', function (): void {
    app()->detectEnvironment(static fn (): string => 'production');

    contentLivewireInstallCommand()
        ->expectsOutputToContain('does not run in the production environment')
        ->assertFailed();
});

it('inspects host assets non-destructively and guides missing lines, tailwind 4, alpine, and csp', function (): void {
    withTempContentLivewireHostApp(function (string $hostPath): void {
        $cssFile = "{$hostPath}/resources/css/app.css";
        $jsFile = "{$hostPath}/resources/js/app.js";
        $pkgFile = "{$hostPath}/package.json";
        $viteFile = "{$hostPath}/vite.config.js";

        file_put_contents($cssFile, "/* existing css */\n");
        file_put_contents($jsFile, "import Alpine from 'alpinejs';\nAlpine.start();\n");
        file_put_contents($pkgFile, json_encode(['devDependencies' => ['tailwindcss' => '^3.4.0']], JSON_THROW_ON_ERROR));
        file_put_contents($viteFile, "export default { input: ['resources/css/other.css'] };\n");

        app()->instance(HostAssets::class, new HostAssets(new Filesystem, $hostPath));

        contentLivewireInstallCommand(['--no-interaction' => true])
            ->expectsOutputToContain('Tailwind CSS')
            ->expectsOutputToContain('Add to resources/css/app.css:')
            ->expectsOutputToContain('vendor/studeo/content-livewire/resources/css/content-livewire.css')
            ->expectsOutputToContain('Add to resources/js/app.js:')
            ->expectsOutputToContain('vendor/studeo/content-livewire/dist/content-livewire.js')
            ->expectsOutputToContain('Alpine.start()')
            ->expectsOutputToContain('Vite::useCspNonce()')
            ->expectsOutputToContain('content:install --frontend=livewire')
            ->expectsOutputToContain('ContentAuthorizer and Studeo\\Content\\Contracts\\ContentActorResolver')
            ->expectsOutputToContain('/content-livewire-gallery')
            ->assertSuccessful();

        expect(file_get_contents($cssFile))->toBe("/* existing css */\n")
            ->and(file_get_contents($jsFile))->toBe("import Alpine from 'alpinejs';\nAlpine.start();\n");
    });
});

it('does not overwrite an existing config file even when interactive publishing is confirmed', function (): void {
    $publishedPath = config_path('content-livewire.php');
    $hadExisting = is_file($publishedPath);
    $backup = $hadExisting ? file_get_contents($publishedPath) : null;

    @mkdir(dirname($publishedPath), 0777, true);
    file_put_contents($publishedPath, "<?php\nreturn ['layout' => 'custom.layout'];\n");

    try {
        contentLivewireInstallCommand()
            ->expectsConfirmation('Publish configuration (config/content-livewire.php)?', 'yes')
            ->expectsOutputToContain('config/content-livewire.php exists; it is not changed.')
            ->assertSuccessful();

        expect(file_get_contents($publishedPath))->toBe("<?php\nreturn ['layout' => 'custom.layout'];\n");
    } finally {
        if ($hadExisting && is_string($backup)) {
            file_put_contents($publishedPath, $backup);
        } else {
            @unlink($publishedPath);
        }
    }
});

it('runs cleanly in a fresh process with closed stdin without hanging or mutating files', function (): void {
    withTempContentLivewireHostApp(function (string $hostPath): void {
        $cssFile = "{$hostPath}/resources/css/app.css";
        $jsFile = "{$hostPath}/resources/js/app.js";
        file_put_contents($cssFile, "/* existing css */\n");
        file_put_contents($jsFile, "// existing js\n");

        $root = dirname(__DIR__, 2);
        $process = new Process(
            [PHP_BINARY, "{$root}/tests/Fixtures/Console/install-runner.php", $hostPath],
            $root,
        );
        $process->setInput('');
        $process->setTimeout(15);
        $process->run();

        expect($process->getExitCode())->toBe(0)
            ->and($process->getOutput())->toContain('Add to resources/css/app.css:')
            ->and($process->getOutput())->toContain('Add to resources/js/app.js:')
            ->and(file_exists("{$hostPath}/config/content-livewire.php"))->toBeFalse()
            ->and(file_get_contents($cssFile))->toBe("/* existing css */\n")
            ->and(file_get_contents($jsFile))->toBe("// existing js\n");
    });
});
