import { expect, test } from '@playwright/test';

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

async function contrastRatioFor(locator) {
    return locator.evaluate((el) => {
        function decodeColor(cssColor) {
            const canvas = document.createElement('canvas');
            canvas.width = 1;
            canvas.height = 1;
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, 1, 1);
            ctx.fillStyle = cssColor;
            ctx.fillRect(0, 0, 1, 1);
            const [r, g, b, a] = ctx.getImageData(0, 0, 1, 1).data;
            return { r, g, b, a };
        }

        function resolveBackground(node) {
            let current = node;
            while (current !== null) {
                const bg = getComputedStyle(current).backgroundColor;
                const decoded = decodeColor(bg);
                if (decoded.a > 0) {
                    return decoded;
                }
                current = current.parentElement;
            }
            return { r: 255, g: 255, b: 255, a: 255 };
        }

        function luminance({ r, g, b }) {
            const toLinear = (c) => {
                const s = c / 255;
                return s <= 0.03928 ? s / 12.92 : ((s + 0.055) / 1.055) ** 2.4;
            };
            return 0.2126 * toLinear(r) + 0.7152 * toLinear(g) + 0.0722 * toLinear(b);
        }

        const fg = decodeColor(getComputedStyle(el).color);
        const bg = resolveBackground(el);
        const l1 = luminance(fg);
        const l2 = luminance(bg);
        const lighter = Math.max(l1, l2);
        const darker = Math.min(l1, l2);
        return (lighter + 0.05) / (darker + 0.05);
    });
}

test('repeatable stamping enforces min/max bounds, reordering, and allowedBlockTypes', async ({ page }) => {
    const errors = trackBrowserErrors(page);

    await page.goto('/_harness/login/editor-1');
    await page.goto('/content-livewire-gallery/editor/repeatable?reset=1');

    await expect(page.locator('[data-content-add-section]')).toHaveCount(0);
    await expect(page.locator('[data-content-delete-section]')).toHaveCount(0);

    const itemsSection = page.locator('section[data-content-section="items"]');
    await expect(itemsSection.locator('[data-content-repeatable-bounds]')).toContainText('2 / 3');
    await expect(itemsSection.locator('article[data-content-article]')).toHaveCount(2);

    await itemsSection.locator('[data-content-stamp-article]').click();
    await expect(itemsSection.locator('[data-content-repeatable-bounds]')).toContainText('3 / 3');
    await expect(itemsSection.locator('article[data-content-article]')).toHaveCount(3);
    await expect(itemsSection.locator('[data-content-stamp-article]')).toBeDisabled();

    const secondHeadingBefore = await itemsSection.locator('article[data-content-article]').nth(1).locator('h3[data-content-heading]').textContent();
    await itemsSection.locator('article[data-content-article]').nth(1).locator('[data-content-article-move-up]').click();
    await expect(itemsSection.locator('article[data-content-article]').nth(0).locator('h3[data-content-heading]')).toHaveText(secondHeadingBefore ?? '');
    await page.reload();
    await expect(itemsSection.locator('article[data-content-article]').nth(0).locator('h3[data-content-heading]')).toHaveText(secondHeadingBefore ?? '');

    await itemsSection.locator('article[data-content-article]').nth(2).locator('[data-content-delete-article]').click();
    await itemsSection.locator('article[data-content-article]').nth(2).locator('[data-content-delete-article-confirm]').click();
    await expect(itemsSection.locator('[data-content-repeatable-bounds]')).toContainText('2 / 3');

    await itemsSection.locator('article[data-content-article]').nth(1).locator('[data-content-delete-article]').click();
    await itemsSection.locator('article[data-content-article]').nth(1).locator('[data-content-delete-article-confirm]').click();
    await expect(itemsSection.locator('[data-content-repeatable-bounds]')).toContainText('1 / 3');
    await expect(itemsSection.locator('article[data-content-article]')).toHaveCount(1);
    await expect(itemsSection.locator('article[data-content-article]').first().locator('[data-content-delete-article]')).toBeDisabled();

    const notesOptions = await page.locator('section[data-content-section="notes"] [data-content-add-block-type] option').allTextContents();
    expect(notesOptions.map((item) => item.trim())).toEqual(['text', 'cta']);

    expect(errors).toEqual([]);
});

test('freeform section/article/block CRUD, metadata drawers, visibility, and reordering persist cleanly', async ({ page }) => {
    const errors = trackBrowserErrors(page);

    await page.goto('/_harness/login/editor-1');
    await page.goto('/content-livewire-gallery/editor/freeform?reset=1');

    await expect(page.locator('section[data-content-section]')).toHaveCount(2);
    await page.locator('[data-content-add-section]').click();
    await expect(page.locator('section[data-content-section]')).toHaveCount(3);

    const newSection = page.locator('section[data-content-section]').nth(2);

    await newSection.locator('[data-content-edit-section]').click();
    await expect(page.locator('[data-content-structural-drawer]')).toBeVisible();
    await page.locator('[data-content-structural-eyebrow]').fill('Custom Eyebrow');
    await page.locator('[data-content-structural-heading]').fill('Custom Added Section');
    await page.locator('[data-content-structural-variant]').selectOption('accent');
    await page.locator('[data-content-structural-save]').click();
    await expect(page.locator('[data-content-structural-drawer]')).toHaveCount(0);
    await expect(newSection).toHaveAttribute('data-content-variant', 'accent');
    await expect(newSection.locator('[data-content-section-header]')).toContainText('Custom Added Section');

    await newSection.locator('[data-content-toggle-section-visibility]').click();
    await expect(newSection).toHaveAttribute('data-content-hidden', 'true');
    await expect(newSection.locator('[data-content-section-hidden-badge]')).toBeVisible();
    await page.locator('[data-content-preview-toggle]').click();
    await expect(page.locator('section[data-content-section]')).toHaveCount(2);
    await page.locator('[data-content-preview-toggle]').click();
    await newSection.locator('[data-content-toggle-section-visibility]').click();
    await expect(newSection.locator('[data-content-section-hidden-badge]')).toHaveCount(0);

    await newSection.locator('[data-content-section-move-up]').click();
    await expect(page.locator('section[data-content-section]').nth(1).locator('[data-content-section-header]')).toContainText('Custom Added Section');
    await page.reload();
    await expect(page.locator('section[data-content-section]').nth(1).locator('[data-content-section-header]')).toContainText('Custom Added Section');

    const movedSection = page.locator('section[data-content-section]').nth(1);
    await movedSection.locator('[data-content-add-article]').click();
    const addedArticle = movedSection.locator('article[data-content-article]').first();
    await expect(addedArticle).toBeVisible();

    await addedArticle.locator('[data-content-edit-article]').click();
    await expect(page.locator('[data-content-structural-drawer]')).toBeVisible();
    await page.locator('[data-content-structural-heading]').fill('Structured Article');
    await page.locator('[data-content-structural-layout]').selectOption('split');
    await page.locator('[data-content-structural-variant]').selectOption('featured');
    await page.locator('[data-content-structural-save]').click();
    await expect(page.locator('[data-content-structural-drawer]')).toHaveCount(0);
    await expect(addedArticle).toHaveAttribute('data-content-layout', 'split');
    await expect(addedArticle).toHaveAttribute('data-content-variant', 'featured');

    await addedArticle.locator('[data-content-add-block-type]').selectOption('text');
    await addedArticle.locator('[data-content-add-block]').click();
    await expect(addedArticle.locator('[data-content-block-type="text"]')).toHaveCount(1);

    await addedArticle.locator('[data-content-add-block-type]').selectOption('cta');
    await addedArticle.locator('[data-content-add-block]').click();
    await expect(addedArticle.locator('[data-content-block-type="cta"]')).toHaveCount(1);

    await addedArticle.locator('[data-content-block-item]').nth(1).locator('[data-content-block-move-up]').click();
    await expect(addedArticle.locator('[data-content-block-item]').nth(0).locator('[data-content-block-type="cta"]')).toBeVisible();
    await addedArticle.locator('[data-content-block-item]').nth(0).locator('[data-content-toggle-block-visibility]').click();
    await expect(addedArticle.locator('[data-content-block-item]').nth(0).locator('[data-content-block-hidden-badge]')).toBeVisible();

    await addedArticle.locator('[data-content-block-item]').nth(0).locator('[data-content-delete-block]').click();
    await addedArticle.locator('[data-content-block-item]').nth(0).locator('[data-content-delete-block-confirm]').click();
    await expect(addedArticle.locator('[data-content-block-item]')).toHaveCount(1);

    await addedArticle.locator('[data-content-delete-article]').click();
    await addedArticle.locator('[data-content-delete-article-confirm]').click();
    await expect(movedSection.locator('article[data-content-article]')).toHaveCount(0);

    await movedSection.locator('[data-content-delete-section]').click();
    await movedSection.locator('[data-content-delete-section-confirm]').click();
    await expect(page.locator('section[data-content-section]')).toHaveCount(2);

    expect(errors).toEqual([]);
});

test('enforces CSS tokens in light/dark themes, readable contrast, strict CSP, and XSS sanitization', async ({ page }) => {
    const errors = trackBrowserErrors(page);

    await page.addInitScript(() => {
        window.__cspViolations = [];
        document.addEventListener('securitypolicyviolation', (event) => {
            window.__cspViolations.push(`${event.violatedDirective}:${event.blockedURI}`);
        });
    });

    await page.goto('/_harness/login/editor-1');
    await page.goto('/_harness/csp-on');
    await page.goto('/content-livewire-gallery/editor/freeform?reset=1');

    const lightContrast = await contrastRatioFor(page.locator('[data-content-draft-bar]'));
    expect(lightContrast).toBeGreaterThanOrEqual(4.5);

    const lightBgToken = await page.evaluate(() => getComputedStyle(document.documentElement).getPropertyValue('--studeo-color-background').trim());
    expect(lightBgToken.toLowerCase()).toBe('#fafafa');

    await page.evaluate(() => document.documentElement.classList.add('dark'));
    const darkBgToken = await page.evaluate(() => getComputedStyle(document.documentElement).getPropertyValue('--studeo-color-background').trim());
    const darkAccentToken = await page.evaluate(() => getComputedStyle(document.documentElement).getPropertyValue('--studeo-color-accent').trim());
    expect(darkBgToken.toLowerCase()).toBe('#09090b');
    expect(darkAccentToken.toLowerCase()).toBe('#a78bfa');

    const darkContrast = await contrastRatioFor(page.locator('[data-content-draft-bar]'));
    expect(darkContrast).toBeGreaterThanOrEqual(4.5);

    await page.locator('section[data-content-section="intro"] [data-content-inspect-trigger]').first().click();
    await expect(page.locator('[data-content-inspector-drawer]')).toBeVisible();
    await page.locator('[data-content-inspector-drawer] select').selectOption('html');
    await page.locator('[data-content-inspector-drawer] textarea').fill(
        '<script>window.__xss=1</script><img src=x onerror="window.__xss=2"><a href="javascript:alert(1)">Bad</a><p>Safe text</p>',
    );
    await page.locator('[data-content-inspector-save]').click();
    await expect(page.locator('[data-content-inspector-drawer]')).toHaveCount(0);
    await expect(page.locator('section[data-content-section="intro"] [data-content-text-body]').first()).toContainText('Safe text');

    await page.reload();

    const bodyLocator = page.locator('section[data-content-section="intro"] [data-content-text-body]').first();
    await expect(bodyLocator).toContainText('Safe text');
    const sanitizedHtml = await bodyLocator.innerHTML();
    expect(sanitizedHtml).not.toContain('<script');
    expect(sanitizedHtml).not.toContain('onerror');
    expect(sanitizedHtml).not.toContain('javascript:');

    const xssFlag = await page.evaluate(() => window.__xss);
    expect(xssFlag).toBeUndefined();

    const violations = await page.evaluate(() => window.__cspViolations);
    expect(violations).toEqual([]);
    await page.goto('/_harness/csp-off');
    expect(errors).toEqual([]);
});

test('fails closed on denied capabilities and emits zero structural chrome or wire directives for guests', async ({ page }) => {
    const errors = trackBrowserErrors(page);

    await page.goto('/_harness/login/editor-1');
    await page.goto('/content-livewire-gallery/editor/freeform?reset=1');
    await page.goto('/_harness/deny/content.section.create');
    await page.goto('/_harness/deny/content.article.delete');
    await page.goto('/content-livewire-gallery/editor/freeform');
    await expect(page.locator('[data-content-draft-bar]')).toBeVisible();

    await expect(page.locator('[data-content-add-section]')).toHaveCount(0);
    await expect(page.locator('[data-content-delete-article]')).toHaveCount(0);

    await page.goto('/_harness/logout');
    for (const slug of ['repeatable', 'freeform']) {
        const res = await page.goto(`/content-livewire-gallery/editor/${slug}`);
        expect(res?.status()).toBe(200);
        expect(res?.headers()['x-robots-tag']).toBe('noindex, nofollow');
        const docHtml = await page.locator('[data-content-document]').innerHTML();
        expect(docHtml).not.toContain('wire:');
        await expect(page.locator('[data-studeo-scope]')).toHaveCount(0);
        await expect(page.locator('[data-content-section-controls]')).toHaveCount(0);
        await expect(page.locator('[data-content-article-controls]')).toHaveCount(0);
        await expect(page.locator('[data-content-block-controls]')).toHaveCount(0);
    }

    expect(errors).toEqual([]);
});
