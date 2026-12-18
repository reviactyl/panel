import { describe, expect, it, vi } from 'vitest';
import { namespacesForPath } from './i18nNamespaces';

describe('namespaces needed before a page renders', () => {
    it.each([
        ['/auth/login', ['auth', 'dashboard/account', 'server/users']],
        ['/', ['dashboard/account', 'server/users', 'notifications', 'dashboard/index']],
        ['/account/api', ['dashboard/account', 'server/users', 'notifications', 'dashboard/index']],
        [
            '/server/abc',
            ['dashboard/account', 'server/users', 'notifications', 'server/index', 'server/console', 'server/console'],
        ],
        [
            '/server/abc/files',
            [
                'dashboard/account',
                'server/users',
                'notifications',
                'server/index',
                'server/console',
                'server/files',
                'server/recycle',
                'generic',
                'validation',
            ],
        ],
        [
            '/server/abc/unknown',
            ['dashboard/account', 'server/users', 'notifications', 'server/index', 'server/console'],
        ],
    ])('%s', (path, expected) => {
        expect(namespacesForPath(path)).toEqual(expected);
    });
});

describe('embedded page translations', () => {
    it('loads every file manager namespace and its fallback without another request', async () => {
        const path = '/server/abc/files';
        const namespaces = ['strings', 'routes', ...namespacesForPath(path)];
        const locale = '/locales/locale.json?locale=de%2Ben&namespace=' + encodeURIComponent(namespaces.join(','));
        const fetch = vi.fn(async () => new Response('{}'));
        vi.stubGlobal('fetch', fetch);
        vi.stubGlobal('PanelUser', { language: 'de' });
        window.history.replaceState(null, '', path);
        const { seedPrefetched, clearPrefetched } = await import('./api/prefetch');
        try {
            seedPrefetched({
                [locale]: JSON.stringify({
                    de: { validation: { label: 'Datei' } },
                    en: { strings: { label: 'File' } },
                }),
            });
            const { default: i18n } = await import('./i18n');
            await vi.waitFor(() => expect(i18n.isInitialized).toBe(true));
            expect(i18n.t('validation:label')).toBe('Datei');
            expect(i18n.t('strings:label')).toBe('File');
            expect(fetch).not.toHaveBeenCalled();
        } finally {
            clearPrefetched();
            vi.unstubAllGlobals();
            window.history.replaceState(null, '', '/');
        }
    });
});
