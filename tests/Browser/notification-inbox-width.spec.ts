import { execFileSync } from 'node:child_process';
import { resolve, sep } from 'node:path';
import { expect, test, type Cookie, type Page } from '@playwright/test';

test.use({ locale: 'en', reducedMotion: 'reduce' });

let fixture: string;
let demoCookies: Cookie[] | undefined;

async function openInbox(page: Page, direction: 'ltr' | 'rtl') {
    const demo = process.env.NOTIFICATION_INBOX_DEMO_URL;
    const base = demo || 'http://panel.test';
    if (demo && demoCookies) {
        await page.context().addCookies(demoCookies);
    } else if (demo) {
        await page.goto(`${base}/auth/login`);
        await page.locator('input[name=username]').fill('demo');
        await page.locator('input[name=password]').fill('demo');
        await page.locator('button[type=submit]').click();
        await page.waitForURL(`${base}/`);
        demoCookies = await page.context().cookies();
    } else {
        fixture ??= execFileSync('php', ['tests/Fixtures/auth-page.php', '/account', 'classic'], {
            env: {
                ...process.env,
                APP_ENV: 'testing',
                APP_ENVIRONMENT_ONLY: 'false',
                APP_URL: base,
                APP_KEY: 'SomeRandomString3232RandomString',
                CACHE_STORE: 'array',
                SESSION_DRIVER: 'array',
                REDIS_CLIENT: 'predis',
            },
            encoding: 'utf8',
            maxBuffer: 10 * 1024 * 1024,
        });
        const publicPath = resolve('public');
        await page.route('**/*', async (route) => {
            const url = new URL(route.request().url());
            if (url.origin !== base) return route.abort();
            if (url.pathname === '/account') return route.fulfill({ contentType: 'text/html', body: fixture });
            if (url.pathname === '/locales/locale.json') {
                return route.fulfill({ contentType: 'application/json', body: '{}' });
            }
            if (url.pathname === '/api/client/notifications') {
                return route.fulfill({
                    json: {
                        data: [
                            {
                                id: 'example',
                                data: {
                                    event: 'custom',
                                    title: 'Server update',
                                    body: 'A detailed server notification that wraps naturally on a narrow display.',
                                    url: '/account',
                                },
                                read_at: null,
                                created_at: '2026-12-01T12:00:00Z',
                            },
                        ],
                        unread: 1,
                        last_page: 1,
                    },
                });
            }
            if (url.pathname.startsWith('/api/')) {
                return route.fulfill({ json: { data: [], categories: [], unread: 0, last_page: 1 } });
            }
            const path = resolve(publicPath, `.${url.pathname}`);
            if (!path.startsWith(publicPath + sep)) return route.abort();
            try {
                await route.fulfill({ path });
            } catch {
                await route.abort();
            }
        });
    }
    await page.goto(`${base}/account`);
    await page.waitForFunction(
        () => document.documentElement.style.getPropertyValue('--subuser-preview-offset') === '0px',
    );
    await page.evaluate((direction) => (document.documentElement.dir = direction), direction);
    if (page.viewportSize()!.width < 1024) {
        const mobileToggle = page.getByRole('button', { name: 'Show sidebar', exact: true });
        await mobileToggle.or(page.locator('div.lg\\:hidden button:visible')).click();
    }
    const trigger = page.getByRole('button', { name: /^Notifications/ });
    await trigger.focus();
    await page.keyboard.press('Enter');
    await expect(page.getByRole('dialog').getByRole('heading', { name: 'Notifications', exact: true })).toBeVisible();
    await expect(page.locator('[id^=headlessui-dialog-panel]')).not.toHaveAttribute('data-closed');
    await expect(page.locator('[id^=headlessui-dialog-panel]')).toHaveCSS('translate', 'none');
    return trigger;
}

async function expectContained(page: Page) {
    const panel = page.locator('[id^=headlessui-dialog-panel]');
    const bounds = await panel.evaluate((node) => node.getBoundingClientRect().toJSON());
    const viewport = page.viewportSize()!;
    expect(bounds.left).toBeGreaterThanOrEqual(8);
    expect(bounds.right).toBeLessThanOrEqual(viewport.width - 8);
    expect(bounds.top).toBeGreaterThanOrEqual(0);
    expect(bounds.bottom).toBeLessThanOrEqual(viewport.height);
    for (const name of ['Close', 'All', 'Unread', 'Mark all read']) {
        const button = page.getByRole('dialog').getByRole('button', { name, exact: true });
        await expect(button).toBeInViewport();
        const control = await button.evaluate((node) => node.getBoundingClientRect().toJSON());
        expect(control.left).toBeGreaterThanOrEqual(bounds.left);
        expect(control.right).toBeLessThanOrEqual(bounds.right);
    }
    return bounds;
}

for (const direction of ['ltr', 'rtl'] as const) {
    test(`inbox fits every width from 640 through 671 in ${direction}`, async ({ page }, testInfo) => {
        await page.setViewportSize({ width: 640, height: 768 });
        const trigger = await openInbox(page, direction);
        for (let width = 640; width <= 671; width++) {
            await page.setViewportSize({ width, height: 768 });
            await expectContained(page);
        }
        await page.setViewportSize({ width: 640, height: 768 });
        await page.screenshot({ path: testInfo.outputPath(`640-${direction}.png`) });
        await page.keyboard.press('Escape');
        await expect(page.getByRole('dialog')).toHaveCount(0);
        await expect(trigger).toBeFocused();
    });

    for (const width of [320, 375, 639, 672, 1440, 1920]) {
        test(`inbox controls remain usable at ${width}px in ${direction}`, async ({ page }, testInfo) => {
            await page.setViewportSize({ width, height: width < 640 ? 568 : 900 });
            await openInbox(page, direction);
            const bounds = await expectContained(page);
            if (width >= 672) expect(bounds.width).toBe(Math.min(416, width - 264));
            const dialog = page.getByRole('dialog');
            await dialog.getByRole('button', { name: 'Unread', exact: true }).click();
            await expect(dialog.getByRole('button', { name: 'Unread', exact: true })).toHaveAttribute(
                'aria-pressed',
                'true',
            );
            await dialog.getByRole('button', { name: 'All', exact: true }).click();
            await expect(dialog.getByRole('button', { name: 'All', exact: true })).toHaveAttribute(
                'aria-pressed',
                'true',
            );
            await page.screenshot({ path: testInfo.outputPath(`${width}-${direction}.png`) });
            await dialog.getByRole('button', { name: 'Close', exact: true }).click();
            await expect(dialog).toHaveCount(0);
        });
    }
}
