import { act, type ComponentType, type ReactNode } from 'react';
import { createRoot, type Root } from 'react-dom/client';
import { fireEvent } from '@testing-library/dom';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import type { Server } from '@/api/server/getServer';
import type { Schedule, Task } from '@/api/server/schedules/getServerSchedules';
import { ServerContext } from '@/state/server';
import TaskDetailsModal from './TaskDetailsModal';

const mocks = vi.hoisted(() => ({ saveTask: vi.fn(), clearFlashes: vi.fn(), addError: vi.fn() }));
vi.mock('@/api/server/schedules/createOrUpdateScheduleTask', () => ({ default: mocks.saveTask }));
vi.mock('@/plugins/useFlash', () => ({ default: () => mocks }));
vi.mock('@/plugins/usePermissions', () => ({ usePermissions: () => [true, true, true, true, true] }));
vi.mock('@/hoc/asModal', () => ({ default: () => (Component: ComponentType) => Component }));
vi.mock('@/components/FlashMessageRender', () => ({ default: () => null }));
vi.mock('@/reviactyl/elements/FormikSwitch', () => ({ default: () => null }));
vi.mock('@/reviactyl/components/button/index', () => ({
    Button: ({ children, ...props }: { children: ReactNode; type: 'submit'; disabled: boolean }) => (
        <button {...props}>{children}</button>
    ),
}));

const task = (id: number, sequenceId: number, timeOffset: number): Task => ({
    id,
    sequenceId,
    timeOffset,
    action: 'command',
    payload: 'say Test',
    continueOnFailure: false,
    isQueued: false,
    createdAt: new Date(),
    updatedAt: new Date(),
});
const schedule = (tasks: Task[]) => ({ id: 1, tasks }) as Schedule;
let container: HTMLDivElement;
let root: Root;

const render = async (tasks: Task[], editing?: Task) => {
    const Setup = () => {
        const store = ServerContext.useStore();
        store.getActions().server.setServer({ uuid: 'server-uuid', featureLimits: { backups: 1 } } as Server);
        return <TaskDetailsModal schedule={schedule(tasks)} task={editing} visible />;
    };
    await act(async () =>
        root.render(
            <ServerContext.Provider>
                <Setup />
            </ServerContext.Provider>,
        ),
    );
};
const offset = () => container.querySelector<HTMLInputElement>('input[name="timeOffset"]')!;
const submit = async () => {
    await act(async () => fireEvent.submit(container.querySelector('form')!));
};
beforeEach(() => {
    Object.assign(globalThis, { IS_REACT_ACT_ENVIRONMENT: true });
    vi.clearAllMocks();
    mocks.saveTask.mockResolvedValue(task(1, 1, 0));
    container = document.createElement('div');
    root = createRoot(container);
});
afterEach(async () => act(() => root.unmount()));

describe('first task offsets', () => {
    it('disables the offset for the first new task and submits zero', async () => {
        await render([]);
        expect(offset().disabled).toBe(true);
        expect(offset().value).toBe('0');
        await act(async () =>
            fireEvent.change(container.querySelector('textarea')!, { target: { value: 'say Test' } }),
        );
        await submit();
        expect(mocks.saveTask).toHaveBeenCalledWith(
            'server-uuid',
            1,
            undefined,
            expect.objectContaining({ timeOffset: '0' }),
        );
    });

    it('resolves a saved positive offset for the actual first task with legacy sequence gaps', async () => {
        const first = task(1, 4, 120);
        await render([task(2, 9, 60), first], first);
        expect(offset().disabled).toBe(true);
        expect(offset().value).toBe('0');
        await submit();
        expect(mocks.saveTask).toHaveBeenCalledWith('server-uuid', 1, 1, expect.objectContaining({ timeOffset: '0' }));
    });

    it.each([false, true])('keeps later offsets editable when editing=%s', async (editing) => {
        const later = task(2, 2, 60);
        await render([task(1, 1, 0), later], editing ? later : undefined);
        expect(offset().disabled).toBe(false);
        expect(offset().value).toBe(editing ? '60' : '0');
        await act(async () => {
            fireEvent.change(offset(), { target: { value: '90' } });
            fireEvent.change(container.querySelector('textarea')!, { target: { value: 'say Test' } });
        });
        await submit();
        expect(mocks.saveTask).toHaveBeenCalledWith(
            'server-uuid',
            1,
            editing ? 2 : undefined,
            expect.objectContaining({ timeOffset: '90' }),
        );
    });
});
