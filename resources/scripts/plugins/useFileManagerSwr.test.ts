import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import loadDirectory from '@/api/server/files/loadDirectory';
import { prepareRootDirectory, readDirectory, waitForPreparedRootDirectory } from './useFileManagerSwr';

const state = vi.hoisted(() => ({ session: new AbortController().signal }));
vi.mock('@/api/http', () => ({ getHttpSessionSignal: () => state.session }));
vi.mock('@/api/server/files/loadDirectory', () => ({ default: vi.fn() }));
vi.mock('@/state/server', () => ({ ServerContext: {} }));

beforeEach(() => {
    vi.useFakeTimers();
    state.session = new AbortController().signal;
    vi.mocked(loadDirectory).mockReset().mockResolvedValue([]);
});

afterEach(() => {
    vi.runOnlyPendingTimers();
    vi.useRealTimers();
    sessionStorage.clear();
});

it('shares the root listing between press, click and first render only', async () => {
    prepareRootDirectory('server-one', 'one');
    prepareRootDirectory('server-one', 'one');
    await readDirectory('one', '/');
    expect(loadDirectory).toHaveBeenCalledTimes(1);
    await readDirectory('one', '/');
    expect(loadDirectory).toHaveBeenCalledTimes(2);
});

it.each(['server', 'session', 'preview', 'directory', 'expiry', 'failure'])(
    'does not reuse a listing after a change in %s',
    async (change) => {
        if (change === 'failure') vi.mocked(loadDirectory).mockRejectedValueOnce(new Error('offline'));
        prepareRootDirectory('server-one', 'one');
        await Promise.resolve();
        if (change === 'session') state.session = new AbortController().signal;
        if (change === 'preview') sessionStorage.setItem('reviactyl:subuser-preview-token', 'preview');
        if (change === 'expiry') vi.advanceTimersByTime(1600);
        await readDirectory(change === 'server' ? 'two' : 'one', change === 'directory' ? '/other' : '/');
        expect(loadDirectory).toHaveBeenCalledTimes(2);
    },
);

it('keeps an in-flight navigation listing available to the first render', async () => {
    let resolve!: (files: []) => void;
    vi.mocked(loadDirectory).mockImplementationOnce(() => new Promise((done) => (resolve = done)));
    prepareRootDirectory('server-one', 'one');
    expect(waitForPreparedRootDirectory('server-two')).toBeUndefined();
    const preparing = waitForPreparedRootDirectory('server-one');
    vi.advanceTimersByTime(3000);
    resolve([]);
    await preparing;
    await readDirectory('one', '/');
    expect(loadDirectory).toHaveBeenCalledTimes(1);
});
