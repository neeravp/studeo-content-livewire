import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

import { expect, test } from '@playwright/test';

import { artisan } from './support/host.mjs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const bin = (name) => path.join(root, 'node_modules/.bin', name);
const committed = path.join(root, 'dist/content-livewire.js');

function buildInto(folder, cwd = root) {
    const output = path.join(cwd, folder);

    fs.rmSync(output, { recursive: true, force: true });
    execFileSync(bin('vite'), ['build', '--outDir', folder, '--emptyOutDir'], { cwd, stdio: 'ignore' });

    return path.join(output, 'content-livewire.js');
}

function trackBrowserErrors(page) {
    const errors = [];

    page.on('console', (message) => {
        if (message.type() === 'error') {
            errors.push(`console.error: ${message.text()}`);
        }
    });
    page.on('pageerror', (error) => {
        errors.push(`pageerror: ${error.message}`);
    });

    return errors;
}

test('gallery renders all 10 primitives, showcase links, noindex header and meta, CSS tokens, and compiled JS without errors', async ({ page }) => {
    const errors = trackBrowserErrors(page);

    const response = await page.goto('/content-livewire-gallery');
    expect(response?.status()).toBe(200);
    expect(response?.headers()['x-robots-tag']).toBe('noindex, nofollow');

    await expect(page.locator('tr[data-component]')).toHaveCount(10);
    for (const key of ['document', 'section', 'article', 'slot', 'block', 'text', 'list', 'image', 'cta', 'embed']) {
        await expect(page.locator(`tr[data-component="${key}"]`)).toBeVisible();
    }
    for (const slug of ['fluxnrg', 'kjkce', 'pmctquest', 'freeform']) {
        await expect(page.locator(`a[data-showcase-link="${slug}"]`)).toBeVisible();
    }
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'noindex, nofollow');

    const primaryBg = await page.locator('#content-primary-probe').evaluate((el) => getComputedStyle(el).backgroundColor);
    const tokenColor = await page.locator('#content-token-probe').evaluate((el) => getComputedStyle(el).color);
    const scriptReady = await page.evaluate(() => document.documentElement.dataset.contentLivewireScript);

    expect(primaryBg).toBe('rgb(124, 58, 237)');
    expect(tokenColor).toBe('rgb(124, 58, 237)');
    expect(scriptReady).toBe('ready');
    expect(errors).toEqual([]);
});

test('archetype showcases render semantic public markup, focal images, native dialog lightbox, and accordion without errors', async ({ page }) => {
    const errors = trackBrowserErrors(page);

    const fluxnrgResponse = await page.goto('/content-livewire-gallery/fluxnrg');
    expect(fluxnrgResponse?.status()).toBe(200);
    expect(fluxnrgResponse?.headers()['x-robots-tag']).toBe('noindex, nofollow');
    await expect(page.locator('section[data-content-section="pillars"] article[data-content-article]')).toHaveCount(2);
    await expect(page.locator('section[data-content-section="pillars"] img')).toHaveCount(1);
    const heroObjectPosition = await page.locator('section[data-content-section="hero"] img').evaluate((el) => getComputedStyle(el).objectPosition);
    expect(heroObjectPosition).toBe('50% 45%');
    const fluxnrgDocHtml = await page.locator('[data-content-document="fluxnrg.landing"]').innerHTML();
    expect(fluxnrgDocHtml).not.toContain('wire:');
    expect(fluxnrgDocHtml).not.toContain('contenteditable');

    const kjkceResponse = await page.goto('/content-livewire-gallery/kjkce');
    expect(kjkceResponse?.status()).toBe(200);
    const dialog = page.locator('dialog[data-content-lightbox]');
    await expect(dialog).not.toHaveAttribute('open', '');
    await page.locator('[data-content-lightbox-open]').click();
    await expect(dialog).toHaveAttribute('open', '');
    await page.locator('[data-content-lightbox-close]').click();
    await expect(dialog).not.toHaveAttribute('open', '');

    const pmctResponse = await page.goto('/content-livewire-gallery/pmctquest');
    expect(pmctResponse?.status()).toBe(200);
    const applyCta = page.locator('a[data-content-block-type="cta"]');
    await expect(applyCta).toHaveAttribute('target', '_blank');
    await expect(applyCta).toHaveAttribute('rel', 'noopener noreferrer');
    await expect(page.locator('[data-resource-badge="CORE"]')).toBeVisible();

    const freeformResponse = await page.goto('/content-livewire-gallery/freeform');
    expect(freeformResponse?.status()).toBe(200);
    await expect(page.locator('[data-content-section="hidden-section"]')).toHaveCount(0);
    await expect(page.locator('[data-content-block-type="embed"]')).toHaveCount(0);
    const details = page.locator('details[data-content-list-item]');
    await details.locator('summary').click();
    await expect(details).toHaveAttribute('open', '');

    expect(errors).toEqual([]);
});

test('install command runs non-destructively in host and reports asset guidance', ({ browserName }) => {
    test.skip(browserName !== 'chromium', 'CLI verification runs once');

    const output = artisan('content-livewire:install', '--no-interaction');

    expect(output).toContain('Add to resources/css/app.css:');
    expect(output).toContain('Add to resources/js/app.js:');
    expect(output).toContain('Next: build assets');
});

test('compiled script is reproducible across directories, excludes Alpine, and passes tsc', ({ browserName }) => {
    test.skip(browserName !== 'chromium', 'Build verification runs once');

    const builtHere = buildInto('build/rebuild-here');
    assert.equal(fs.readFileSync(builtHere, 'utf8'), fs.readFileSync(committed, 'utf8'));

    const copy = path.join(root, 'build/rebuild-copy/nested');
    fs.rmSync(path.join(root, 'build/rebuild-copy'), { recursive: true, force: true });
    fs.mkdirSync(copy, { recursive: true });

    for (const name of ['resources/js', 'vite.config.ts', 'tsconfig.json', 'package.json']) {
        fs.mkdirSync(path.dirname(path.join(copy, name)), { recursive: true });
        fs.cpSync(path.join(root, name), path.join(copy, name), { recursive: true });
    }

    fs.symlinkSync(path.join(root, 'node_modules'), path.join(copy, 'node_modules'));

    const builtNested = buildInto('out', copy);
    assert.equal(fs.readFileSync(builtNested, 'utf8'), fs.readFileSync(committed, 'utf8'));
    assert.equal(fs.readFileSync(committed, 'utf8').includes('alpinejs'), false);

    execFileSync(bin('tsc'), ['--noEmit'], { cwd: root, stdio: 'pipe' });

    fs.rmSync(path.join(root, 'build/rebuild-here'), { recursive: true, force: true });
    fs.rmSync(path.join(root, 'build/rebuild-copy'), { recursive: true, force: true });
});
