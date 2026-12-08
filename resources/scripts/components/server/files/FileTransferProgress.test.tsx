import { act, type ReactNode } from 'react';
import { createRoot, type Root } from 'react-dom/client';
import { createStore, StoreProvider } from 'easy-peasy';
import { fireEvent } from '@testing-library/dom';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import files from '@/state/server/files';
import FileManagerStatus from './FileManagerStatus';
import UrlDownloadButton from './UrlDownloadButton';

const mocks = vi.hoisted(() => ({ pull: vi.fn(), downloads: vi.fn(), mutate: vi.fn(), error: vi.fn() }));
vi.mock('@/api/server/files/pullFile', () => ({ default: mocks.pull }));
vi.mock('@/api/server/files/getFileDownloads', () => ({ default: mocks.downloads }));
vi.mock('@/plugins/useFileManagerSwr', () => ({ default: () => ({ mutate: mocks.mutate }) }));
vi.mock('@/plugins/useFlash', () => ({
    useFlashKey: () => ({ clearFlashes: vi.fn(), clearAndAddHttpError: mocks.error }),
}));
vi.mock('@/components/FlashMessageRender', () => ({ default: () => null }));
vi.mock('react-i18next', () => ({ useTranslation: () => ({ t: (key: string) => key }) }));
vi.mock('@/state/server', async () => {
    const { useStoreState, useStoreActions } = await import('easy-peasy');
    return { ServerContext: { useStoreState, useStoreActions } };
});
vi.mock('@/reviactyl/elements/tooltip/Tooltip', () => ({
    default: ({ children }: { children: ReactNode }) => children,
}));
vi.mock('@/hoc/asDialog', () => ({
    default:
        () =>
        (Component: () => ReactNode) =>
        ({ open }: { open: boolean }) =>
            open && <Component />,
}));
vi.mock('@/reviactyl/elements/dialog', async () => {
    const { createContext } = await import('react');
    return {
        Dialog: Object.assign(
            ({ open, children }: { open: boolean; children: ReactNode }) => open && <div>{children}</div>,
            { Footer: ({ children }: { children: ReactNode }) => children },
        ),
        DialogWrapperContext: createContext({ close: vi.fn(), setProps: vi.fn() }),
    };
});

const makeStore = (uuid = 'server-uuid') => createStore({ files, server: { data: { uuid } } });
let store: ReturnType<typeof makeStore>;
let container: HTMLDivElement;
let root: Root;
const rings = () => Array.from(container.querySelectorAll<SVGElement>('circle[stroke-dasharray]'));
const expectThemedRings = (count: number) => {
    expect(rings()).toHaveLength(count);
    rings().forEach((ring) => {
        expect(ring.getAttribute('stroke')).toBe('currentColor');
        expect(ring.previousElementSibling!.getAttribute('stroke')).toBe('currentColor');
        expect(ring.previousElementSibling!.classList.contains('opacity-25')).toBe(true);
    });
};

beforeEach(() => {
    Object.assign(globalThis, { IS_REACT_ACT_ENVIRONMENT: true });
    vi.useFakeTimers();
    vi.clearAllMocks();
    mocks.downloads.mockReset().mockResolvedValue([]);
    store = makeStore();
    container = document.createElement('div');
    document.body.append(container);
    root = createRoot(container);
});
afterEach(async () => {
    await act(async () => root.unmount());
    container.remove();
    document.documentElement.className = '';
    vi.useRealTimers();
});

describe.each(['light', 'dark'])('%s file transfer indicators', (theme) => {
    beforeEach(() => {
        document.documentElement.className = theme;
    });

    it('inherits the foreground for aggregate and per-file upload arcs as progress changes and cancellation works', async () => {
        const abort = new AbortController();
        store.getActions().files.pushFileUpload({
            name: 'upload',
            data: { name: 'test.txt', loaded: 25, total: 100, abort },
        });
        await act(async () =>
            root.render(
                <StoreProvider store={store}>
                    <FileManagerStatus />
                </StoreProvider>,
            ),
        );
        expectThemedRings(1);
        expect(Number(rings()[0]!.style.strokeDashoffset)).toBeCloseTo(0.75 * 28 * Math.PI);
        await act(async () => container.querySelector('button')!.click());
        expectThemedRings(2);
        await act(async () => store.getActions().files.setUploadProgress({ name: 'upload', loaded: 75 }));
        rings().forEach((ring) => expect(Number(ring.style.strokeDashoffset)).toBeCloseTo(0.25 * 28 * Math.PI));
        await act(async () => store.getActions().files.setUploadProgress({ name: 'upload', loaded: 100 }));
        rings().forEach((ring) => expect(Number(ring.style.strokeDashoffset)).toBe(0));
        await act(async () => container.querySelector('code')!.parentElement!.querySelector('button')!.click());
        expect(abort.signal.aborted).toBe(true);
        expectThemedRings(0);
    });

    it('shows an animated themed URL download arc until the download finishes and refreshes files', async () => {
        mocks.pull.mockResolvedValue('download-id');
        mocks.downloads
            .mockResolvedValueOnce([])
            .mockResolvedValueOnce([{ identifier: 'download-id' }])
            .mockResolvedValueOnce([]);
        await act(async () =>
            root.render(
                <StoreProvider store={store}>
                    <UrlDownloadButton />
                </StoreProvider>,
            ),
        );
        expectThemedRings(0);
        await act(async () => container.querySelector('button')!.click());
        await act(async () =>
            fireEvent.change(container.querySelector('#url')!, {
                target: { value: 'https://example.com/test.zip' },
            }),
        );
        const download = Array.from(container.querySelectorAll('button')).find(
            (button) => button.textContent === 'url-download.download',
        )!;
        await act(async () => download.click());
        expect(mocks.pull).toHaveBeenCalledWith('server-uuid', 'https://example.com/test.zip', '/');
        expectThemedRings(1);
        expect(rings()[0]!.classList.contains('animate-spin')).toBe(true);
        expect(Number(rings()[0]!.style.strokeDashoffset)).toBeCloseTo(0.25 * 28 * Math.PI);
        await act(async () => vi.advanceTimersByTime(2000));
        expectThemedRings(1);
        await act(async () => vi.advanceTimersByTime(2000));
        expectThemedRings(0);
        expect(mocks.mutate).toHaveBeenCalledOnce();
        expect(mocks.error).not.toHaveBeenCalled();
    });
});

describe('concurrent URL downloads', () => {
    const start = async (filename: string) => {
        await act(async () =>
            container.querySelector<HTMLButtonElement>('button[aria-label="url-download.button"]')!.click(),
        );
        await act(async () =>
            fireEvent.change(container.querySelector('#url')!, {
                target: { value: `https://example.com/${filename}` },
            }),
        );
        const submit = Array.from(container.querySelectorAll('button')).find(
            (button) => button.textContent === 'url-download.download',
        )!;
        await act(async () => submit.click());
    };

    it.each(['first', 'second'])('keeps the other transfer visible when %s finishes first', async (finished) => {
        mocks.pull.mockResolvedValueOnce('first').mockResolvedValueOnce('second');
        mocks.downloads
            .mockResolvedValueOnce([])
            .mockResolvedValueOnce([{ identifier: 'first' }, { identifier: 'second' }]);
        await act(async () =>
            root.render(
                <StoreProvider store={store}>
                    <UrlDownloadButton />
                </StoreProvider>,
            ),
        );
        await start('first.zip');
        expectThemedRings(1);
        await start('second.zip');
        expectThemedRings(2);
        await act(async () => vi.advanceTimersByTime(2000));
        expectThemedRings(2);
        expect(mocks.mutate).not.toHaveBeenCalled();

        const remaining = finished === 'first' ? 'second' : 'first';
        mocks.downloads.mockResolvedValueOnce([{ identifier: remaining }]);
        await act(async () => vi.advanceTimersByTime(2000));
        expectThemedRings(1);
        expect(mocks.mutate).toHaveBeenCalledOnce();

        mocks.downloads.mockResolvedValueOnce([{ identifier: remaining }]);
        await act(async () => vi.advanceTimersByTime(2000));
        expectThemedRings(1);
        expect(mocks.mutate).toHaveBeenCalledOnce();

        mocks.downloads.mockResolvedValueOnce([]);
        await act(async () => vi.advanceTimersByTime(2000));
        expectThemedRings(0);
        expect(mocks.mutate).toHaveBeenCalledTimes(2);
        expect(mocks.error).not.toHaveBeenCalled();
    });
});

describe('returning to Files', () => {
    const mount = async (nextStore = store) => {
        await act(async () =>
            root.render(
                <StoreProvider store={nextStore}>
                    <UrlDownloadButton />
                </StoreProvider>,
            ),
        );
    };
    const leave = async () => {
        await act(async () => root.render(null));
    };
    const start = async () => {
        await act(async () =>
            container.querySelector<HTMLButtonElement>('button[aria-label="url-download.button"]')!.click(),
        );
        await act(async () =>
            fireEvent.change(container.querySelector('#url')!, {
                target: { value: 'https://example.com/held.zip' },
            }),
        );
        await act(async () =>
            Array.from(container.querySelectorAll('button'))
                .find((button) => button.textContent === 'url-download.download')!
                .click(),
        );
    };

    it('restores a submitted transfer on remount and refreshes files exactly once when it completes', async () => {
        mocks.pull.mockResolvedValueOnce('held');
        await mount();
        await start();
        expectThemedRings(1);
        await leave();
        mocks.downloads.mockResolvedValue([{ identifier: 'held', progress: 0.5 }]);
        await mount();
        expectThemedRings(1);
        expect(mocks.pull).toHaveBeenCalledOnce();
        await act(async () => vi.advanceTimersByTime(2000));
        expectThemedRings(1);
        expect(mocks.mutate).not.toHaveBeenCalled();
        mocks.downloads.mockResolvedValue([]);
        await act(async () => vi.advanceTimersByTime(2000));
        expectThemedRings(0);
        expect(mocks.mutate).toHaveBeenCalledOnce();
        await act(async () => vi.advanceTimersByTime(6000));
        expect(mocks.mutate).toHaveBeenCalledOnce();
    });

    it('does not restore a transfer that completed while Files was unmounted', async () => {
        mocks.pull.mockResolvedValueOnce('finished');
        await mount();
        await start();
        await leave();
        await mount();
        expectThemedRings(0);
        expect(mocks.downloads).toHaveBeenCalledTimes(2);
        expect(mocks.mutate).not.toHaveBeenCalled();
        await act(async () => vi.advanceTimersByTime(6000));
        expect(mocks.downloads).toHaveBeenCalledTimes(2);
    });

    it.each(['first', 'second'])('keeps recovered transfers independent when %s completes first', async (finished) => {
        mocks.downloads.mockResolvedValueOnce([{ identifier: 'first' }, { identifier: 'second' }]);
        await mount();
        expectThemedRings(2);
        const remaining = finished === 'first' ? 'second' : 'first';
        mocks.downloads.mockResolvedValue([{ identifier: remaining }]);
        await act(async () => vi.advanceTimersByTime(2000));
        expectThemedRings(1);
        expect(mocks.mutate).toHaveBeenCalledOnce();
        mocks.downloads.mockResolvedValue([]);
        await act(async () => vi.advanceTimersByTime(2000));
        expectThemedRings(0);
        expect(mocks.mutate).toHaveBeenCalledTimes(2);
    });

    it('retries discovery after a transient Agent failure', async () => {
        mocks.downloads.mockRejectedValueOnce(new Error('unavailable')).mockResolvedValue([{ identifier: 'active' }]);
        await mount();
        expectThemedRings(0);
        await act(async () => vi.advanceTimersByTime(2000));
        expectThemedRings(1);
        expect(mocks.mutate).not.toHaveBeenCalled();
    });

    it('ignores a stale discovery response after another server is selected', async () => {
        let resolve!: (downloads: { identifier: string }[]) => void;
        mocks.downloads.mockImplementationOnce(
            () =>
                new Promise((done) => {
                    resolve = done;
                }),
        );
        await mount();
        const nextStore = makeStore('another-server');
        await mount(nextStore);
        expect(mocks.downloads).toHaveBeenLastCalledWith('another-server');
        await act(async () => resolve([{ identifier: 'old-server-download' }]));
        expectThemedRings(0);
        expect(mocks.mutate).not.toHaveBeenCalled();
    });

    it('clears old server indicators and ignores a late submission response on server navigation', async () => {
        mocks.downloads.mockResolvedValueOnce([{ identifier: 'old-active' }]);
        let resolve!: (identifier: string) => void;
        mocks.pull.mockImplementationOnce(
            () =>
                new Promise((done) => {
                    resolve = done;
                }),
        );
        await mount();
        expectThemedRings(1);
        await start();
        await mount(makeStore('another-server'));
        expectThemedRings(0);
        await act(async () => resolve('late-old-submission'));
        expectThemedRings(0);
        expect(mocks.mutate).not.toHaveBeenCalled();
    });

    it('does not lose a submission when the initial discovery response arrives late', async () => {
        let resolve!: (downloads: { identifier: string }[]) => void;
        mocks.downloads.mockImplementationOnce(
            () =>
                new Promise((done) => {
                    resolve = done;
                }),
        );
        mocks.pull.mockResolvedValueOnce('new-submission');
        await mount();
        await start();
        await act(async () => resolve([]));
        expectThemedRings(1);
        mocks.downloads.mockResolvedValue([{ identifier: 'new-submission' }]);
        await act(async () => vi.advanceTimersByTime(2000));
        expectThemedRings(1);
        expect(mocks.mutate).not.toHaveBeenCalled();
    });

    it('does not duplicate a submission discovered before its POST response arrives', async () => {
        let resolve!: (downloads: { identifier: string }[]) => void;
        let finishSubmission!: (identifier: string) => void;
        mocks.downloads.mockImplementationOnce(
            () =>
                new Promise((done) => {
                    resolve = done;
                }),
        );
        mocks.pull.mockImplementationOnce(
            () =>
                new Promise((done) => {
                    finishSubmission = done;
                }),
        );
        await mount();
        await start();
        await act(async () => resolve([{ identifier: 'new-submission' }]));
        expectThemedRings(1);
        await act(async () => finishSubmission('new-submission'));
        expectThemedRings(1);
        mocks.downloads.mockResolvedValue([]);
        await act(async () => vi.advanceTimersByTime(2000));
        expectThemedRings(0);
        expect(mocks.mutate).toHaveBeenCalledOnce();
    });
});
