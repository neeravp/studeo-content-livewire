import { execFileSync, spawnSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

export const port = Number(process.env.STUDEO_PORT || 8145);

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../../..');

export const paths = {
    root,
    build: `${root}/build`,
    host: `${root}/build/host`,
    overlay: `${root}/tests/browser/support/host-overlay`,
    skeleton: `${root}/vendor/orchestra/testbench-core/laravel`,
};

function run(command, args, cwd) {
    const result = spawnSync(command, args, { cwd, stdio: 'inherit' });

    if (result.status !== 0) {
        throw new Error(`Failed (${result.status}): ${command} ${args.join(' ')}`);
    }
}

function listFiles(folder, base = folder) {
    return fs.readdirSync(folder, { withFileTypes: true }).flatMap((entry) => {
        const full = `${folder}/${entry.name}`;

        return entry.isDirectory() ? listFiles(full, base) : [path.relative(base, full)];
    });
}

function removeIfExists(target) {
    try {
        fs.lstatSync(target);
        fs.rmSync(target, { recursive: true, force: true });
    } catch {
        // Not present.
    }
}

function buildHostSkeleton() {
    removeIfExists(paths.host);
    fs.cpSync(paths.skeleton, paths.host, {
        recursive: true,
        filter: (src) => path.basename(src) !== 'vendor',
    });

    const cacheDir = `${paths.host}/bootstrap/cache`;
    fs.mkdirSync(cacheDir, { recursive: true });

    for (const file of fs.readdirSync(cacheDir)) {
        if (file.endsWith('.php') || file === 'testbench.yaml') {
            fs.rmSync(`${cacheDir}/${file}`, { force: true });
        }
    }

    fs.symlinkSync('../../vendor', `${paths.host}/vendor`);

    for (const dir of [
        'database',
        'storage/app/public',
        'storage/app/private/livewire-tmp',
        'storage/framework/sessions',
        'storage/framework/views',
        'storage/framework/cache',
        'storage/framework/testing',
        'storage/logs',
    ]) {
        fs.mkdirSync(`${paths.host}/${dir}`, { recursive: true });
    }

    const storageLink = `${paths.host}/public/storage`;
    removeIfExists(storageLink);
    fs.symlinkSync('../storage/app/public', storageLink);

    const sqlitePath = `${paths.host}/database/database.sqlite`;
    if (!fs.existsSync(sqlitePath)) {
        fs.writeFileSync(sqlitePath, '');
    }
}

function applyOverlay() {
    for (const file of listFiles(paths.overlay)) {
        const destination = `${paths.host}/${file}`;
        fs.mkdirSync(path.dirname(destination), { recursive: true });
        fs.copyFileSync(`${paths.overlay}/${file}`, destination);
    }
}

function writeEnv() {
    const sqlitePath = `${paths.host}/database/database.sqlite`;
    const env = [
        'APP_NAME=ContentLivewireHarness',
        'APP_ENV=local',
        'APP_DEBUG=true',
        'APP_KEY=base64:dGhpc2lzMzJ0ZXN0a2V5Zm9yY29udGVudGx3MTIzNDU=',
        `APP_URL=http://127.0.0.1:${port}`,
        'DB_CONNECTION=sqlite',
        `DB_DATABASE=${sqlitePath}`,
        'SESSION_DRIVER=file',
        'CACHE_STORE=file',
        'QUEUE_CONNECTION=sync',
        'LOG_CHANNEL=single',
        '',
    ].join('\n');

    fs.writeFileSync(`${paths.host}/.env`, env);
}

export function prepareHost() {
    fs.mkdirSync(paths.build, { recursive: true });

    if (!fs.existsSync(paths.host) || process.env.STUDEO_REBUILD_HOST === '1') {
        buildHostSkeleton();
    }

    applyOverlay();
    writeEnv();

    for (const dir of ['storage/app/public', 'storage/app/private/livewire-tmp']) {
        fs.mkdirSync(`${paths.host}/${dir}`, { recursive: true });
    }

    const publicStorage = `${paths.host}/public/storage`;
    removeIfExists(publicStorage);
    fs.symlinkSync('../storage/app/public', publicStorage);

    fs.copyFileSync(`${paths.root}/vendor/studeo/blade-ui/dist/studeo.js`, `${paths.host}/public/studeo.js`);
    fs.copyFileSync(`${paths.root}/dist/content-livewire.js`, `${paths.host}/public/content-livewire.js`);

    run(`${paths.root}/node_modules/.bin/tailwindcss`, [
        '-i',
        `${paths.host}/resources/css/harness.css`,
        '-o',
        `${paths.host}/public/harness.css`,
    ], paths.root);

    run('php', ['artisan', 'config:clear'], paths.host);
    run('php', ['artisan', 'view:clear'], paths.host);
    run('php', ['artisan', 'migrate:fresh', '--force'], paths.host);
}

export function artisan(...args) {
    return execFileSync('php', ['artisan', ...args], { cwd: paths.host }).toString();
}
