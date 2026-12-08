import { act, type ReactNode } from 'react';
import { createRoot, type Root } from 'react-dom/client';
import { createStore, StoreProvider } from 'easy-peasy';
import { SWRConfig } from 'swr';
import { getByRole, queryByRole } from '@testing-library/dom';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import http from '@/api/http';
import FlashMessageRender from '@/components/FlashMessageRender';
import flashes from '@/state/flashes';
import type { ServerBackup } from '@/api/server/types';
import BackupContainer from './BackupContainer';

vi.mock('@/api/http', async (importOriginal) => ({
    ...(await importOriginal<typeof import('@/api/http')>()),
    default: { get: vi.fn() },
}));
vi.mock('@/state/server', () => ({
    ServerContext: {
        useStoreState: (selector: (state: unknown) => unknown) =>
            selector({ server: { data: { uuid: 'server-uuid', featureLimits: { backups: 3 } } } }),
    },
}));
vi.mock('@/plugins/useWebsocketEvent', () => ({ default: vi.fn() }));
vi.mock('react-i18next', () => ({ useTranslation: () => ({ t: (key: string) => key }) }));
vi.mock('@/extensions/ExtensionSlot', () => ({ ExtensionSlot: () => null }));
vi.mock('@/reviactyl/elements/Can', () => ({ default: ({ children }: { children: ReactNode }) => children }));
vi.mock('@/reviactyl/elements/ServerContentBlock', () => ({
    default: ({ children, showFlashKey }: { children: ReactNode; showFlashKey?: string }) => (
        <>
            {showFlashKey && <FlashMessageRender byKey={showFlashKey} />}
            {children}
        </>
    ),
}));
vi.mock('./BackupRow', () => ({ default: ({ backup }: { backup: ServerBackup }) => <p>{backup.name}</p> }));
vi.mock('./CreateBackupButton', () => ({ default: () => <button>Create backup</button> }));

const response = (withBackup: boolean) => ({
    data: {
        data: withBackup
            ? [{ attributes: { uuid: 'backup-uuid', name: 'Recovered backup', created_at: '2026-12-01T00:00:00Z' } }]
            : [],
        meta: {
            backup_count: withBackup ? 1 : 0,
            pagination: {
                total: withBackup ? 1 : 0,
                count: withBackup ? 1 : 0,
                per_page: 20,
                current_page: 1,
                total_pages: 1,
            },
        },
    },
});
let root: Root;
let container: HTMLDivElement;
const mount = async () => {
    const store = createStore({ flashes });
    await act(async () =>
        root.render(
            <StoreProvider store={store}>
                <SWRConfig value={{ provider: () => new Map(), shouldRetryOnError: false, revalidateOnFocus: false }}>
                    <BackupContainer />
                </SWRConfig>
            </StoreProvider>,
        ),
    );
};
beforeEach(() => {
    Object.assign(globalThis, { IS_REACT_ACT_ENVIRONMENT: true });
    vi.mocked(http.get).mockReset();
    vi.spyOn(console, 'error').mockImplementation(() => {});
    container = document.createElement('div');
    root = createRoot(container);
});
afterEach(async () => {
    await act(async () => root.unmount());
    vi.restoreAllMocks();
});

describe('initial backup list failures', () => {
    it.each([true, false])('allows retrying into a successful response (has backups: %s)', async (withBackup) => {
        vi.mocked(http.get).mockRejectedValueOnce(new Error('Backup list unavailable'));
        await mount();
        expect(getByRole(container, 'alert').textContent).toContain('Backup list unavailable');
        expect(container.querySelector('.animate-spin')).toBeNull();
        const retry = getByRole(container, 'button', { name: 'preview-retry' }) as HTMLButtonElement;
        let finish!: (value: ReturnType<typeof response>) => void;
        vi.mocked(http.get).mockReturnValueOnce(new Promise((resolve) => (finish = resolve)));
        await act(async () => retry.click());
        expect(retry.disabled).toBe(true);
        expect(getByRole(container, 'alert').textContent).toContain('Backup list unavailable');
        await act(async () => finish(response(withBackup)));
        expect(queryByRole(container, 'alert')).toBeNull();
        expect(queryByRole(container, 'button', { name: 'preview-retry' })).toBeNull();
        expect(container.textContent).toContain(withBackup ? 'Recovered backup' : 'no-backups');
        expect(http.get).toHaveBeenCalledTimes(2);
        expect(http.get).toHaveBeenLastCalledWith('/api/client/servers/server-uuid/backups', { params: { page: 1 } });
    });

    it('shows the empty state after an initial successful empty response', async () => {
        vi.mocked(http.get).mockResolvedValueOnce(response(false));
        await mount();
        expect(container.textContent).toContain('no-backups');
        expect(container.querySelector('.animate-spin')).toBeNull();
        expect(queryByRole(container, 'alert')).toBeNull();
    });
});
