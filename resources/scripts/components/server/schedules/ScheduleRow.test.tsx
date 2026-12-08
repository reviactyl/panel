import { execFileSync } from 'node:child_process';
import { act } from 'react';
import { createRoot, type Root } from 'react-dom/client';
import { createInstance } from 'i18next';
import { I18nextProvider } from 'react-i18next';
import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import type { Server } from '@/api/server/getServer';
import type { Schedule } from '@/api/server/schedules/getServerSchedules';
import { ServerContext } from '@/state/server';
import ScheduleRow from './ScheduleRow';

const schedules = JSON.parse(
    execFileSync('php', ['-r', 'echo json_encode(require "lang/es/server/schedules.php", JSON_THROW_ON_ERROR);'], {
        encoding: 'utf8',
    }),
);
schedules['last-run-at'] = schedules['last-run-at'].replace(':time', '{{time}}');

const schedule: Schedule = {
    id: 1,
    name: 'Daily commands',
    cron: { minute: '0', hour: '12', dayOfMonth: '*', month: '*', dayOfWeek: '*' },
    isActive: true,
    isProcessing: false,
    onlyWhenOnline: false,
    lastRunAt: null,
    nextRunAt: null,
    createdAt: new Date('2026-11-01T00:00:00Z'),
    updatedAt: new Date('2026-11-01T00:00:00Z'),
    tasks: [],
};

let container: HTMLDivElement;
let root: Root;
let store: ReturnType<typeof ServerContext.useStore>;
const CaptureStore = () => {
    store = ServerContext.useStore();
    return null;
};

beforeEach(async () => {
    vi.stubGlobal('IS_REACT_ACT_ENVIRONMENT', true);
    container = document.createElement('div');
    root = createRoot(container);
    await act(async () =>
        root.render(
            <ServerContext.Provider>
                <CaptureStore />
            </ServerContext.Provider>,
        ),
    );
});

afterEach(async () => {
    await act(async () => root.unmount());
    vi.unstubAllGlobals();
});

const render = async (lastRunAt: Date | null, timezone: string | null = 'America/Los_Angeles') => {
    const i18n = createInstance();
    await i18n.init({ lng: 'es', fallbackLng: false, resources: { es: { 'server/schedules': schedules } } });
    act(() => {
        store.getActions().server.setServer({
            id: 'server-id',
            uuid: 'server-uuid',
            timezone,
            defaultTimezone: 'Asia/Tokyo',
        } as Server);
    });
    await act(async () =>
        root.render(
            <ServerContext.Provider>
                <I18nextProvider i18n={i18n}>
                    <ScheduleRow schedule={{ ...schedule, lastRunAt }} />
                </I18nextProvider>
            </ServerContext.Provider>,
        ),
    );
};

it('translates both the last-run label and never fallback from the selected locale', async () => {
    await render(null);
    expect(container.textContent).toContain('Última ejecución en: nunca');
    expect(container.textContent).not.toContain('Last run at');
    expect(container.textContent).not.toContain('never');
});

it.each([
    ['America/Los_Angeles', 'Nov 3 at 4:00 AM PST'],
    [null, 'Nov 3 at 9:00 PM UTC+9'],
])('keeps translated actual runs in the server timezone (%s)', async (timezone, expected) => {
    await render(new Date('2026-11-03T12:00:00Z'), timezone);
    expect(container.textContent).toContain(`Última ejecución en: ${expected}`);
    expect(container.textContent).not.toContain('Last run at');
    expect(container.textContent).not.toContain('nunca');
});
