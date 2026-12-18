import { execFileSync } from 'node:child_process';
import { resolve, sep } from 'node:path';
import { expect, test } from '@playwright/test';

test('preloads account settings and falls back when navigation reads time out', async ({ page }) => {
    const origin = 'http://panel.test';
    const publicPath = resolve('public');
    let release!: () => void;
    let started!: () => void;
    const response = new Promise<void>((resolve) => (release = resolve));
    const request = new Promise<void>((resolve) => (started = resolve));
    let releaseBanner!: () => void;
    let bannerStarted!: () => void;
    const bannerResponse = new Promise<void>((resolve) => (releaseBanner = resolve));
    const bannerRequest = new Promise<void>((resolve) => (bannerStarted = resolve));
    let releaseSlowRequests!: () => void;
    const slowRequests = new Promise<void>((resolve) => (releaseSlowRequests = resolve));
    let notificationRequests = 0;
    let bannerRequests = 0;
    let dashboardBatches = 0;

    await page.route('**/*', async (route) => {
        const url = new URL(route.request().url());
        if (url.origin !== origin) return route.abort();
        if (url.pathname === '/' || url.pathname === '/locales/locale.json') {
            const html = execFileSync('php', ['tests/Fixtures/auth-page.php', url.pathname + url.search, 'admin'], {
                env: {
                    ...process.env,
                    APP_ENV: 'testing',
                    APP_ENVIRONMENT_ONLY: 'false',
                    APP_URL: origin,
                    APP_KEY: 'SomeRandomString3232RandomString',
                    CACHE_STORE: 'array',
                    SESSION_DRIVER: 'array',
                    REDIS_CLIENT: 'predis',
                },
                encoding: 'utf8',
            });
            return route.fulfill({ contentType: url.pathname === '/' ? 'text/html' : 'application/json', body: html });
        }
        if (url.pathname === '/locales/list.json') {
            return route.fulfill({ json: { en: { name: 'English', flag: 'us' } } });
        }
        if (url.pathname === '/api/client/account/notifications') {
            const attempt = ++notificationRequests;
            if (attempt === 1) {
                started();
                await response;
            } else if (attempt === 2) {
                await slowRequests;
            }
            return route.fulfill({
                json: {
                    categories: [{ category: 'backups', database: attempt < 3, email: false, emailAvailable: true }],
                },
            });
        }
        if (url.pathname === '/api/client/alerts' && url.searchParams.get('placement') === 'account') {
            bannerRequests++;
            bannerStarted();
            await bannerResponse;
            return route.fulfill({
                json: {
                    data: [
                        {
                            attributes: {
                                uuid: 'account-alert',
                                type: 'warning',
                                title: 'Secure your account',
                                message: 'Two-factor authentication is unavailable for this example.',
                            },
                        },
                    ],
                },
            });
        }
        if (url.pathname === '/api/client/page-data' && url.searchParams.get('path') === '/') {
            dashboardBatches++;
            await slowRequests;
            return route.fulfill({ json: { data: {} } });
        }
        if (url.pathname === '/api/client') {
            return route.fulfill({
                json: {
                    data: [],
                    meta: { pagination: { total: 0, count: 0, per_page: 50, current_page: 1, total_pages: 1 } },
                },
            });
        }
        if (url.pathname.startsWith('/api/')) return route.fulfill({ json: { data: [], categories: [] } });
        const asset = resolve(publicPath, `.${url.pathname}`);
        if (!asset.startsWith(publicPath + sep)) return route.abort();
        try {
            await route.fulfill({ path: asset });
        } catch {
            await route.abort();
        }
    });

    await page.goto(origin);
    const accountLink = page.getByRole('link', { name: 'Account Overview', exact: true });
    await expect(accountLink).toBeVisible();
    const firstPaint = page.evaluate(
        () =>
            new Promise<{ banner: boolean; notifications: boolean; selectedLanguage?: string }>((resolve) => {
                const observer = new MutationObserver(() => {
                    const content = document.querySelector('[data-panel-page]');
                    if (!content?.textContent.includes('Account Overview')) return;
                    const language = [...content.querySelectorAll('label')].find(
                        (label) => label.textContent === 'Panel Language',
                    );
                    observer.disconnect();
                    resolve({
                        banner: [...document.querySelectorAll('[role=alert]')].some((node) =>
                            node.textContent.includes('Secure your account'),
                        ),
                        notifications: !!content.querySelector('fieldset'),
                        selectedLanguage: (language?.control as HTMLSelectElement | undefined)?.value,
                    });
                });
                observer.observe(document.getElementById('app')!, { childList: true, subtree: true });
            }),
    );
    await accountLink.click();
    try {
        await Promise.all([request, bannerRequest]);
        release();
        await expect(page.getByText('Secure your account')).toHaveCount(0);
        await expect(page).toHaveURL(`${origin}/`);
        await expect(page.getByRole('heading', { name: 'Your Servers' })).toBeVisible();
        await expect(page.getByRole('group', { name: 'Notification type' })).toHaveCount(0);
    } finally {
        release();
        releaseBanner();
    }

    await expect(page).toHaveURL(`${origin}/account/`);
    expect(await firstPaint).toEqual({ banner: true, notifications: true, selectedLanguage: 'en' });
    await expect(page.getByRole('group', { name: 'Notification type' })).toBeVisible();
    await expect(page.getByRole('combobox', { name: 'Panel Language' })).toHaveValue('en');
    await expect(page.getByText('Loading notification settings…')).toHaveCount(0);
    expect(notificationRequests).toBe(1);
    expect(bannerRequests).toBe(1);

    try {
        const preference = page.getByRole('checkbox', { name: 'Backups Panel' });
        await expect(preference).toBeChecked();
        await page.getByRole('link', { name: 'Dashboard', exact: true }).click();
        await expect(page).toHaveURL(`${origin}/`, { timeout: 2000 });
        await expect(page.getByText('There are no servers associated with your account.')).toBeVisible();
        expect(dashboardBatches).toBe(1);

        await accountLink.click();
        await expect(page).toHaveURL(`${origin}/account/`);
        await expect.poll(() => notificationRequests).toBe(3);
        await expect(preference).not.toBeChecked();
    } finally {
        releaseSlowRequests();
    }
});
