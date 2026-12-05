import zlib from 'node:zlib';

import { expect, test } from '@playwright/test';

function crc32(buffer) {
    let crc = 0xffffffff;
    for (const byte of buffer) {
        crc ^= byte;
        for (let bit = 0; bit < 8; bit++) {
            crc = (crc & 1) !== 0 ? (crc >>> 1) ^ 0xedb88320 : crc >>> 1;
        }
    }

    return (crc ^ 0xffffffff) >>> 0;
}

function pngChunk(type, data) {
    const typeBytes = Buffer.from(type, 'ascii');
    const length = Buffer.alloc(4);
    length.writeUInt32BE(data.length, 0);
    const crcInput = Buffer.concat([typeBytes, data]);
    const crc = Buffer.alloc(4);
    crc.writeUInt32BE(crc32(crcInput), 0);

    return Buffer.concat([length, typeBytes, data, crc]);
}

function makeTestPngBuffer(width = 64, height = 64) {
    const signature = Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]);
    const ihdr = Buffer.alloc(13);
    ihdr.writeUInt32BE(width, 0);
    ihdr.writeUInt32BE(height, 4);
    ihdr[8] = 8;
    ihdr[9] = 6;
    ihdr[10] = 0;
    ihdr[11] = 0;
    ihdr[12] = 0;

    const stride = 1 + width * 4;
    const raw = Buffer.alloc(stride * height);
    for (let y = 0; y < height; y++) {
        const rowStart = y * stride;
        raw[rowStart] = 0;
        for (let x = 0; x < width; x++) {
            const px = rowStart + 1 + x * 4;
            raw[px] = 124;
            raw[px + 1] = 58;
            raw[px + 2] = 237;
            raw[px + 3] = 255;
        }
    }

    const compressed = zlib.deflateSync(raw);

    return Buffer.concat([
        signature,
        pngChunk('IHDR', ihdr),
        pngChunk('IDAT', compressed),
        pngChunk('IEND', Buffer.alloc(0)),
    ]);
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

test('unauthenticated visitor receives pure public output with no Livewire or editor chrome', async ({ page }) => {
    const errors = trackBrowserErrors(page);

    await page.goto('/_harness/logout');
    const response = await page.goto('/content-livewire-gallery/editor/editorial?reset=1');

    expect(response?.status()).toBe(200);
    expect(response?.headers()['x-robots-tag']).toBe('noindex, nofollow');
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'noindex, nofollow');
    await expect(page.locator('[data-content-text-body]')).toContainText('Original published copy.');

    const docHtml = await page.locator('[data-content-document]').innerHTML();
    expect(docHtml).not.toContain('wire:');
    await expect(page.locator('[data-content-draft-bar]')).toHaveCount(0);
    await expect(page.locator('[data-content-inline-trigger]')).toHaveCount(0);
    await expect(page.locator('[data-content-inspector-drawer]')).toHaveCount(0);
    await expect(page.locator('[data-studeo-scope]')).toHaveCount(0);
    await expect(page.locator('img')).toHaveCount(0);

    expect(errors).toEqual([]);
});

test('authenticated editor runs draft lifecycle, inline edit, image upload + focal picker, and nested list CRUD', async ({ page }) => {
    const errors = trackBrowserErrors(page);

    await page.goto('/_harness/login/editor-1');
    await page.goto('/content-livewire-gallery/editor/editorial?reset=1');

    await expect(page.locator('[data-content-draft-status]')).toContainText('Published');
    const draftBarStyles = await page.locator('[data-content-draft-bar]').evaluate((el) => {
        const probe = document.createElement('div');
        probe.setAttribute('data-studeo-scope', '');
        probe.style.backgroundColor = 'var(--studeo-color-surface)';
        probe.style.borderTop = '1px solid var(--studeo-color-border)';
        probe.style.color = 'var(--studeo-color-text)';
        document.body.appendChild(probe);

        const actual = getComputedStyle(el);
        const expected = getComputedStyle(probe);
        const result = {
            backgroundColor: actual.backgroundColor,
            expectedBackgroundColor: expected.backgroundColor,
            borderTopColor: actual.borderTopColor,
            expectedBorderTopColor: expected.borderTopColor,
            color: actual.color,
            expectedColor: expected.color,
        };
        probe.remove();

        return result;
    });
    expect(draftBarStyles.backgroundColor).not.toBe('rgba(0, 0, 0, 0)');
    expect(draftBarStyles.backgroundColor).not.toBe('transparent');
    expect(draftBarStyles.backgroundColor).toBe(draftBarStyles.expectedBackgroundColor);
    expect(draftBarStyles.borderTopColor).toBe(draftBarStyles.expectedBorderTopColor);
    expect(draftBarStyles.color).toBe(draftBarStyles.expectedColor);

    await expect(page.locator('[data-content-draft-readonly-hint]')).toBeVisible();
    await expect(page.locator('[data-content-preview-toggle]')).toHaveCount(0);
    await expect(page.locator('[data-content-inline-trigger]')).toHaveCount(0);
    await expect(page.locator('[data-content-inspect-trigger]')).toHaveCount(0);
    await expect(page.locator('[data-content-section-controls]')).toHaveCount(0);
    await expect(page.locator('[data-content-article-controls]')).toHaveCount(0);

    await Promise.all([
        page.waitForEvent('load'),
        page.locator('[data-content-draft-start]').click(),
    ]);
    await expect(page.locator('[data-content-draft-status]')).toContainText('Draft');

    // Preview toggle hides and restores editor triggers
    await page.locator('[data-content-preview-toggle]').click();
    await expect(page.locator('[data-content-inline-trigger]')).toHaveCount(0);
    await expect(page.locator('[data-content-image-placeholder]')).toHaveCount(0);
    await page.locator('[data-content-preview-toggle]').click();
    await expect(page.locator('[data-content-inline-trigger]')).toBeVisible();

    // Inline text edit persists across reload
    await page.locator('[data-content-inline-trigger]').click();
    await page.locator('[data-content-inline-input] textarea').fill('Updated editorial copy.');
    await page.locator('[data-content-inline-save]').click();
    await expect(page.locator('[data-content-text-body]')).toContainText('Updated editorial copy.');
    await page.waitForLoadState('networkidle');
    await page.reload();
    await expect(page.locator('[data-content-text-body]')).toContainText('Updated editorial copy.');

    // Image upload + focal point adjustment
    await page.locator('[data-content-image-placeholder] [data-content-inspect-trigger]').click();
    await expect(page.locator('[data-content-inspector-drawer]')).toBeVisible();

    await page.locator('[data-studeo-file-input] input[type="file"]').setInputFiles({
        name: 'test-banner.png',
        mimeType: 'image/png',
        buffer: makeTestPngBuffer(64, 64),
    });

    await expect(page.locator('[data-content-focal-surface] img')).toBeVisible();

    const xInput = page.locator('input[data-content-focal-x-input]');
    const yInput = page.locator('input[data-content-focal-y-input]');
    await xInput.fill('25');
    await yInput.fill('75');
    await page.locator('[data-content-focal-surface]').focus();
    await page.locator('[data-content-focal-surface]').press('ArrowRight');
    await expect(xInput).toHaveValue('26');

    await page.locator('input[data-content-image-alt]').fill('Uploaded banner alt');
    await page.locator('[data-content-inspector-save]').click();
    await expect(page.locator('[data-content-inspector-drawer]')).toHaveCount(0);

    const renderedImage = page.locator('figure[data-content-block="banner"] img');
    await expect(renderedImage).toBeVisible();
    await expect(renderedImage).toHaveAttribute('alt', 'Uploaded banner alt');
    const objectPos = await renderedImage.evaluate((el) => getComputedStyle(el).objectPosition);
    expect(objectPos).toBe('26% 75%');

    // Nested list item add + indent
    await page.locator('[data-content-live-frame]:has([data-content-block="steps"]) [data-content-inspect-trigger]').click();
    await expect(page.locator('[data-content-inspector-drawer]')).toBeVisible();

    await page.locator('input[data-content-list-new-label]').fill('Third step');
    await page.locator('[data-content-list-add]').click();
    await expect(page.locator('[data-content-list-row]', { hasText: 'Third step' })).toBeVisible();

    const thirdRow = page.locator('[data-content-list-row]', { hasText: 'Third step' });
    await thirdRow.locator('[data-content-list-indent]').click();
    await expect(thirdRow.locator('[data-content-list-outdent]')).toBeEnabled();
    await page.locator('[data-content-inspector-close]').click();

    await expect(page.locator('div[data-content-block="steps"] ul ul li', { hasText: 'Third step' })).toBeVisible();

    // Publish with confirmation dialog
    await page.locator('[data-content-publish-trigger]').click();
    await Promise.all([
        page.waitForEvent('load'),
        page.locator('[data-content-publish-confirm]').click(),
    ]);
    await expect(page.locator('[data-content-draft-status]')).toContainText('Published');
    await expect(page.locator('[data-content-text-body]')).toContainText('Updated editorial copy.');

    // Start new draft, edit text, then discard with confirmation dialog
    await Promise.all([
        page.waitForEvent('load'),
        page.locator('[data-content-draft-start]').click(),
    ]);
    await expect(page.locator('[data-content-draft-status]')).toContainText('Draft');
    await page.locator('[data-content-inline-trigger]').click();
    await page.locator('[data-content-inline-input] textarea').fill('Temporary draft copy.');
    await page.locator('[data-content-inline-save]').click();
    await expect(page.locator('[data-content-text-body]')).toContainText('Temporary draft copy.');
    await page.waitForLoadState('networkidle');

    await page.locator('[data-content-discard-trigger]').click();
    await Promise.all([
        page.waitForEvent('load'),
        page.locator('[data-content-discard-confirm]').click(),
    ]);
    await expect(page.locator('[data-content-draft-status]')).toContainText('Published');
    await expect(page.locator('[data-content-text-body]')).toContainText('Updated editorial copy.');

    expect(errors).toEqual([]);
});
