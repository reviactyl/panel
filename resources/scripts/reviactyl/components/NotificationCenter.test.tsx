import { act, type ReactNode } from 'react';
import { createRoot } from 'react-dom/client';
import { SWRConfig } from 'swr';
import { beforeEach, expect, it, vi } from 'vitest';
import NotificationCenter from './NotificationCenter';

const get = vi.hoisted(() => vi.fn());
vi.mock('@/api/http', () => ({ default: { get } }));
vi.mock('@/context/SubuserPreviewContext', () => ({ useSubuserPreview: () => ({ session: null }) }));
vi.mock('react-i18next', () => ({ useTranslation: () => ({ t: (key: string) => key, i18n: { language: 'en' } }) }));
vi.mock('react-router-dom', () => ({
    Link: ({ children, to }: { children: ReactNode; to: string }) => <a href={to}>{children}</a>,
}));
vi.mock('@headlessui/react', () => ({
    Dialog: ({ children, open }: { children: ReactNode; open: boolean }) => (open ? <div>{children}</div> : null),
    DialogBackdrop: () => null,
    DialogPanel: ({ children }: { children: ReactNode }) => <div>{children}</div>,
    DialogTitle: ({ children }: { children: ReactNode }) => <h2>{children}</h2>,
}));

const readNotice = {
    id: 'read',
    data: { event: 'installed', server: 'Read server', url: '/' },
    read_at: '2026-11-05T00:00:00Z',
    created_at: '2026-11-04T00:00:00Z',
};
const unreadNotice = {
    ...readNotice,
    id: 'unread',
    data: { ...readNotice.data, server: 'Unread server' },
    read_at: null,
};
const all = { data: { data: [readNotice, unreadNotice], unread: 1, last_page: 2 } };
const onlyUnread = { data: { data: [unreadNotice], unread: 1, last_page: 1 } };
const deferred = () => {
    let resolve!: (value: typeof all) => void;
    const promise = new Promise<typeof all>((finish) => (resolve = finish));
    return { promise, resolve };
};

beforeEach(() => {
    Object.assign(globalThis, { IS_REACT_ACT_ENVIRONMENT: true });
    get.mockReset();
});

const renderInbox = async () => {
    const container = document.createElement('div');
    const root = createRoot(container);
    const click = async (label: string) => {
        const button = Array.from(container.querySelectorAll('button')).find((node) => node.textContent === label);
        expect(button).toBeDefined();
        await act(async () => button!.click());
    };
    await act(async () =>
        root.render(
            <SWRConfig value={{ provider: () => new Map(), dedupingInterval: 60000 }}>
                <NotificationCenter />
            </SWRConfig>,
        ),
    );
    await click('title1');
    return { container, click, unmount: async () => act(async () => root.unmount()) };
};

it('shows loading instead of read All results while uncached Unread loads, and restores All', async () => {
    const pending = deferred();
    get.mockResolvedValueOnce(all).mockReturnValueOnce(pending.promise);
    const { container, click, unmount } = await renderInbox();
    try {
        expect(container.querySelectorAll('article')).toHaveLength(2);
        await click('unread');
        expect(container.querySelector('button[aria-pressed="true"]')?.textContent).toBe('unread');
        expect(container.querySelectorAll('article')).toHaveLength(0);
        expect(container.querySelector('[role="status"]')?.textContent).toBe('loading');
        expect(container.querySelector('[aria-busy="true"]')).not.toBeNull();
        expect(container.textContent).not.toContain('caught-up');
        await act(async () => pending.resolve(onlyUnread));
        expect(container.querySelectorAll('article')).toHaveLength(1);
        expect(container.textContent).toContain('Unread server');
        expect(container.textContent).not.toContain('Read server');
        expect(container.querySelector('[role="status"]')).toBeNull();
        await click('all');
        expect(container.querySelectorAll('article')).toHaveLength(2);
        expect(container.textContent).toContain('Read server');
        expect(container.textContent).toContain('Unread server');
        expect(get.mock.calls.map(([, options]) => options.params)).toEqual([
            { unread: 0, page: 1 },
            { unread: 1, page: 1 },
        ]);
    } finally {
        await unmount();
    }
});

it('keeps late Unread responses out of All and reuses the matching cached Unread result', async () => {
    const pending = deferred();
    get.mockResolvedValueOnce(all).mockReturnValueOnce(pending.promise);
    const { container, click, unmount } = await renderInbox();
    try {
        await click('unread');
        await click('all');
        await act(async () => pending.resolve(onlyUnread));
        expect(container.querySelectorAll('article')).toHaveLength(2);
        expect(container.textContent).toContain('Read server');
        await click('unread');
        expect(container.querySelectorAll('article')).toHaveLength(1);
        expect(container.textContent).not.toContain('Read server');
        expect(container.textContent).toContain('Unread server');
    } finally {
        await unmount();
    }
});

it('resets filters to page one and ignores a late response for another page', async () => {
    const pending = deferred();
    get.mockResolvedValueOnce(all).mockReturnValueOnce(pending.promise).mockResolvedValueOnce(onlyUnread);
    const { container, click, unmount } = await renderInbox();
    try {
        await click('next');
        expect(container.querySelectorAll('article')).toHaveLength(0);
        expect(container.querySelector('[role="status"]')?.textContent).toBe('loading');
        await click('unread');
        await act(async () => pending.resolve({ data: { data: [readNotice], unread: 1, last_page: 2 } }));
        expect(container.querySelectorAll('article')).toHaveLength(1);
        expect(container.textContent).not.toContain('Read server');
        await click('all');
        expect(container.querySelectorAll('article')).toHaveLength(2);
        expect(container.textContent).toContain('1 / 2');
        expect(get.mock.calls.map(([, options]) => options.params)).toEqual([
            { unread: 0, page: 1 },
            { unread: 0, page: 2 },
            { unread: 1, page: 1 },
        ]);
    } finally {
        await unmount();
    }
});
