import { beforeEach, afterEach, describe, expect, it, vi } from 'vitest';
import { AxiosError, AxiosHeaders, CanceledError } from 'axios';
import http, { resetHttpSession, withHttpSessionTransition } from './http';
import { trackPageData } from './prefetch';

const progress = vi.hoisted(() => ({ startContinuous: vi.fn(), setComplete: vi.fn() }));
beforeEach(() => vi.clearAllMocks());

vi.mock('@/state', () => ({
    store: {
        getActions: () => ({ progress }),
    },
}));

afterEach(() => vi.unstubAllGlobals());

describe('session expiry', () => {
    it.each(['/api/client/servers/example', '/api/client/servers/example/resources'])(
        'returns a stale authenticated page to login on a 401 from %s',
        async (url) => {
            const location = { pathname: '/server/example', href: '/server/example' };
            vi.stubGlobal('window', { location });
            const error = new AxiosError('Unauthenticated', undefined, undefined, undefined, {
                status: 401,
                statusText: 'Unauthorized',
                data: {},
                headers: {},
                config: { headers: new AxiosHeaders() },
            });

            await expect(http.get(url, { adapter: () => Promise.reject(error) })).rejects.toBe(error);
            expect(location.href).toBe('/auth/login');
        },
    );

    it.each([
        ['/auth/login', 401],
        ['/auth/login/checkpoint', 401],
        ['/server/example', 403],
        ['/server/example', 500],
        ['/server/example', undefined],
    ])('preserves errors on %s with status %s without navigating', async (pathname, status) => {
        const location = { pathname, href: pathname };
        vi.stubGlobal('window', { location });
        const error = { response: status ? { status } : undefined };

        await expect(http.get('/api/client', { adapter: () => Promise.reject(error) })).rejects.toBe(error);
        expect(location.href).toBe(pathname);
    });

    it('passes successful authenticated responses through', async () => {
        const location = { pathname: '/server/example', href: '/server/example' };
        vi.stubGlobal('window', { location });
        const response = await http.get('/api/client', {
            adapter: async (config) => ({ config, status: 200, statusText: 'OK', headers: {}, data: { id: 1 } }),
        });

        expect(response.data).toEqual({ id: 1 });
        expect(location.href).toBe('/server/example');
    });
});

describe('historical metrics background requests', () => {
    it.each([false, true])('leaves progress untouched when history rejects: %s', async (reject) => {
        const request = http.get('/api/client/servers/example/resources/history', {
            params: { days: 1 },
            adapter: async (config) => {
                if (reject) throw new AxiosError('Offline', undefined, config);
                return { config, status: 200, statusText: 'OK', headers: {}, data: { data: [] } };
            },
        });
        if (reject) await expect(request).rejects.toThrow('Offline');
        else await expect(request).resolves.toMatchObject({ data: { data: [] } });
        expect(progress.startContinuous).not.toHaveBeenCalled();
        expect(progress.setComplete).not.toHaveBeenCalled();
    });

    it('still shows progress for foreground requests', async () => {
        await http.get('/api/client/servers/example/backups', {
            adapter: async (config) => ({ config, status: 200, statusText: 'OK', headers: {}, data: {} }),
        });
        expect(progress.startContinuous).toHaveBeenCalledOnce();
        expect(progress.setComplete).toHaveBeenCalledOnce();
    });

    it.each(['/api/client/notifications', '/api/client/extensions', '/api/client/servers/example/websocket'])(
        'keeps asynchronous reads to %s out of the progress bar',
        async (url) => {
            await http.get(url, {
                adapter: async (config) => ({ config, status: 200, statusText: 'OK', headers: {}, data: {} }),
            });
            expect(progress.startContinuous).not.toHaveBeenCalled();
            expect(progress.setComplete).not.toHaveBeenCalled();
        },
    );
});

describe('HTTP session transition', () => {
    it('cancels requests started in the previous session and gives new requests a fresh signal', async () => {
        let finish!: () => void;
        let signal: AbortSignal | undefined;
        const request = http.get('/api/client/extensions', {
            adapter: (config) => {
                signal = config.signal as AbortSignal;
                return new Promise((resolve) => {
                    finish = () => resolve({ config, data: {}, status: 200, statusText: 'OK', headers: {} });
                });
            },
        });
        await new Promise((resolve) => setTimeout(resolve, 0));
        resetHttpSession();
        expect(signal?.aborted).toBe(true);
        finish();
        await expect(request).rejects.toMatchObject({ code: 'ERR_CANCELED' });
        await http.get('/api/client', {
            adapter: async (config) => {
                expect(config.signal?.aborted).toBe(false);
                return { config, data: {}, status: 200, statusText: 'OK', headers: {} };
            },
        });
    });
});

describe('logout request ordering', () => {
    it.each(['/auth/logout', '/auth/login', '/auth/login/checkpoint', '/auth/login/passkey'])(
        '%s drains issued requests, blocks queued old-session reads, and releases new-session reads',
        async (path) => {
            let finish!: () => void;
            let enter!: () => void;
            const entered = new Promise<void>((resolve) => {
                enter = resolve;
            });
            const issued = http.get('/api/client/account', {
                adapter: (config) =>
                    new Promise((resolve) => {
                        enter();
                        finish = () => resolve({ config, data: {}, status: 200, statusText: 'OK', headers: {} });
                    }),
            });
            await entered;
            const logout = vi.fn();
            let fresh!: Promise<unknown>;
            const changing = withHttpSessionTransition(async () => {
                await http.post(
                    path,
                    {},
                    {
                        adapter: async (config) => {
                            logout();
                            return { config, data: {}, status: 200, statusText: 'OK', headers: {} };
                        },
                    },
                );
                resetHttpSession();
                fresh = http.get('/auth/alerts', {
                    adapter: async (config) => ({ config, data: {}, status: 200, statusText: 'OK', headers: {} }),
                });
            });
            const staleAdapter = vi.fn();
            const queued = expect(http.get('/api/client/extensions', { adapter: staleAdapter })).rejects.toMatchObject({
                code: 'ERR_CANCELED',
            });
            await new Promise((resolve) => setTimeout(resolve, 0));
            expect(logout).not.toHaveBeenCalled();
            finish();
            await issued;
            await changing;
            await queued;
            await expect(fresh).resolves.toMatchObject({ status: 200 });
            expect(staleAdapter).not.toHaveBeenCalled();
            expect(logout).toHaveBeenCalledOnce();
        },
    );

    it('releases blocked requests without changing the session when logout fails', async () => {
        const before = await http.get('/api/client', {
            adapter: async (config) => ({ config, data: {}, status: 200, statusText: 'OK', headers: {} }),
        });
        let fail!: () => void;
        const changing = withHttpSessionTransition(
            () =>
                new Promise<void>((_, reject) => {
                    fail = () => reject(new Error('offline'));
                }),
        );
        const rejected = expect(changing).rejects.toThrow('offline');
        const queued = http.get('/api/client/extensions', {
            adapter: async (config) => {
                expect(config.signal).toBe(before.config.signal);
                return { config, data: {}, status: 200, statusText: 'OK', headers: {} };
            },
        });
        await new Promise((resolve) => setTimeout(resolve, 0));
        fail();
        await rejected;
        await expect(queued).resolves.toMatchObject({ status: 200 });
    });
});

it.each([300000, 0])(
    'bounds the session drain and cancels long work with timeout %s before logout',
    async (timeout) => {
        vi.useFakeTimers();
        try {
            let issued!: () => void;
            const entered = new Promise<void>((resolve) => {
                issued = resolve;
            });
            const owner = new AbortController();
            let signal: AbortSignal | undefined;
            const request = http.post(
                '/api/client/servers/test/files/decompress',
                {},
                {
                    timeout,
                    signal: owner.signal,
                    adapter: (config) =>
                        new Promise((_, reject) => {
                            signal = config.signal as AbortSignal;
                            signal.addEventListener('abort', () =>
                                reject(new CanceledError('Session changed', config)),
                            );
                            issued();
                        }),
                },
            );
            const cancelled = expect(request).rejects.toMatchObject({ code: 'ERR_CANCELED' });
            await entered;
            const logout = vi.fn();
            const changing = withHttpSessionTransition(async () => {
                expect(signal?.aborted).toBe(true);
                await http.post(
                    '/auth/logout',
                    {},
                    {
                        adapter: async (config) => {
                            logout();
                            return { config, data: {}, status: 200, statusText: 'OK', headers: {} };
                        },
                    },
                );
            });
            await vi.advanceTimersByTimeAsync(499);
            expect(logout).not.toHaveBeenCalled();
            await vi.advanceTimersByTimeAsync(1);
            await changing;
            await cancelled;
            expect(logout).toHaveBeenCalledOnce();
            expect(owner.signal.aborted).toBe(false);
        } finally {
            vi.useRealTimers();
        }
    },
);

describe('responses prefetched by the page', () => {
    const network = vi.fn(async (config) => ({
        config,
        status: 200,
        statusText: 'OK',
        headers: {},
        data: { source: 'network' },
    }));
    const prefetch = (status: number, at: number | undefined = Date.now()) => ({
        at,
        promise: Promise.resolve({
            status,
            body: JSON.stringify({ source: 'prefetch' }),
            headers: { 'content-type': 'application/json' },
        }),
    });

    beforeEach(() => {
        vi.stubGlobal('window', { location: { origin: 'http://panel.test', pathname: '/', href: '/' } });
    });

    it('serves a matching prefetch once, whatever the parameter order', async () => {
        window.__REVIACTYL_PREFETCH__ = { '/api/client?include=category&page=1': prefetch(200) };

        const first = await http.get('/api/client', { params: { page: 1, include: 'category' }, adapter: network });
        const second = await http.get('/api/client', { params: { page: 1, include: 'category' }, adapter: network });

        expect(first.data).toEqual({ source: 'prefetch' });
        expect(second.data).toEqual({ source: 'network' });
        expect(network).toHaveBeenCalledTimes(1);
    });

    it('waits for a prefetch that is still in flight', async () => {
        window.__REVIACTYL_PREFETCH__ = { '/api/client/eggs': prefetch(200, undefined) };

        await expect(http.get('/api/client/eggs', { adapter: network })).resolves.toMatchObject({
            data: { source: 'prefetch' },
        });
        expect(network).not.toHaveBeenCalled();
    });

    it.each([
        ['failed', () => prefetch(500)],
        ['stale', () => prefetch(200, Date.now() - 60_000)],
        ['rejected', () => ({ at: undefined, promise: Promise.reject(new Error('offline')) })],
    ])('requests again when the prefetch %s', async (_, entry) => {
        window.__REVIACTYL_PREFETCH__ = { '/api/client/eggs': entry() };

        await expect(http.get('/api/client/eggs', { adapter: network })).resolves.toMatchObject({
            data: { source: 'network' },
        });
        expect(network).toHaveBeenCalledTimes(1);
    });

    it.each([403, 404, 429])('answers with a prefetched %i instead of asking again', async (status) => {
        window.__REVIACTYL_PREFETCH__ = { '/api/client/eggs': prefetch(status) };

        const error = await http.get('/api/client/eggs', { adapter: network }).catch((caught) => caught);

        expect(error).toBeInstanceOf(AxiosError);
        expect(error.response.status).toBe(status);
        expect(error.response.data).toEqual({ source: 'prefetch' });
        expect(network).not.toHaveBeenCalled();
    });

    it('still sends a stale session to the login page when the prefetch was unauthenticated', async () => {
        const location = { origin: 'http://panel.test', pathname: '/server/example', href: '/server/example' };
        vi.stubGlobal('window', { location });
        window.__REVIACTYL_PREFETCH__ = { '/api/client/eggs': prefetch(401) };

        await expect(http.get('/api/client/eggs', { adapter: network })).rejects.toBeInstanceOf(AxiosError);
        expect(location.href).toBe('/auth/login');
        expect(network).not.toHaveBeenCalled();
    });

    it('never answers other methods or other URLs', async () => {
        window.__REVIACTYL_PREFETCH__ = { '/api/client/eggs': prefetch(200) };

        await http.post('/api/client/eggs', {}, { adapter: network });
        await http.get('/api/client/eggs', { params: { type: 'admin' }, adapter: network });

        expect(network).toHaveBeenCalledTimes(2);
        expect(window.__REVIACTYL_PREFETCH__?.['/api/client/eggs']).toBeDefined();
    });

    it('drops prefetched responses when the session changes', async () => {
        window.__REVIACTYL_PREFETCH__ = { '/api/client/eggs': prefetch(200) };

        resetHttpSession();

        await expect(http.get('/api/client/eggs', { adapter: network })).resolves.toMatchObject({
            data: { source: 'network' },
        });
    });
});

describe('page data loaded for a navigation', () => {
    const network = vi.fn(async (config) => ({
        config,
        status: 200,
        statusText: 'OK',
        headers: {},
        data: { source: 'network' },
    }));

    beforeEach(() => {
        vi.stubGlobal('window', { location: { origin: 'http://panel.test', pathname: '/', href: '/' } });
        network.mockClear();
    });

    it('makes requests issued meanwhile wait for it and use its answers', async () => {
        let resolve!: (responses: Record<string, string>) => void;
        trackPageData(new Promise((done) => (resolve = done)));

        const request = http.get('/api/client', { params: { include: 'category', page: 1 }, adapter: network });
        resolve({ '/api/client?include=category&page=1': '{"source":"page-data"}' });

        await expect(request).resolves.toMatchObject({ data: { source: 'page-data' } });
        expect(network).not.toHaveBeenCalled();
    });

    it('starts independent reads while page data is still in flight', async () => {
        let finish!: () => void;
        trackPageData(new Promise((resolve) => (finish = () => resolve({}))));
        try {
            const request = http.get('/api/client/servers/abc/files/list', { adapter: network });
            await vi.waitFor(() => expect(network).toHaveBeenCalledOnce(), { timeout: 300 });
            await request;
        } finally {
            finish();
        }
    });

    it('discards page data that arrives after a session change', async () => {
        trackPageData(Promise.resolve({ '/api/client/eggs': '{"source":"old"}' }));
        resetHttpSession();
        await expect(http.get('/api/client/eggs', { adapter: network })).resolves.toMatchObject({
            data: { source: 'network' },
        });
    });

    it('does not refill consumed page data when navigation observes the same request again', async () => {
        const page = Promise.resolve({ '/api/client/eggs': '{"source":"page-data"}' });
        trackPageData(page);
        await expect(http.get('/api/client/eggs', { adapter: network })).resolves.toMatchObject({
            data: { source: 'page-data' },
        });
        trackPageData(page);
        await expect(http.get('/api/client/eggs', { adapter: network })).resolves.toMatchObject({
            data: { source: 'network' },
        });
    });

    it('falls back to the network for anything it did not include, or when it fails', async () => {
        trackPageData(Promise.resolve({ '/api/client/eggs': '{}' }));
        await expect(http.get('/api/client/extensions', { adapter: network })).resolves.toMatchObject({
            data: { source: 'network' },
        });

        trackPageData(Promise.reject(new Error('offline')));
        await expect(http.get('/api/client/account/categories', { adapter: network })).resolves.toMatchObject({
            data: { source: 'network' },
        });
    });
});
