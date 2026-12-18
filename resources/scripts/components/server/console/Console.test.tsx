import { act, StrictMode } from 'react';
import { createRoot, type Root } from 'react-dom/client';
import { EventEmitter } from 'events';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import Console from './Console';
import { SocketEvent, SocketRequest } from '@/components/server/events';

const mocks = vi.hoisted(() => ({
    terminals: [] as any[],
    connected: true,
    instance: null as any,
    prepared: undefined as string[] | undefined,
}));
vi.mock('react-router-dom', () => ({
    useRouteLoaderData: () => ({ serverEntry: { server: { id: 'test-server' }, consolePreview: mocks.prepared } }),
}));

vi.mock('@xterm/xterm', () => ({
    Terminal: class {
        element?: HTMLElement;
        addons: any[] = [];
        unicode = { activeVersion: '' };
        options = { fontSize: 12 };
        resize = () => {};
        write = vi.fn();
        writeln = vi.fn();
        clear = vi.fn();
        scrollLines = vi.fn();
        customKeyEventHandler?: (event: KeyboardEvent) => boolean;
        attachCustomKeyEventHandler = vi.fn((handler: (event: KeyboardEvent) => boolean) => {
            this.customKeyEventHandler = handler;
        });
        dispose = vi.fn(() => {
            window.removeEventListener('resize', this.resize);
            this.addons.forEach((addon) => addon.dispose());
            this.element?.remove();
        });
        constructor() {
            mocks.terminals.push(this);
        }
        loadAddon(addon: any) {
            this.addons.push(addon);
        }
        open(container: HTMLElement) {
            this.element = document.createElement('div');
            container.appendChild(this.element);
            window.addEventListener('resize', this.resize);
        }
    },
}));

function addonMock() {
    return class {
        fit = vi.fn();
        dispose = vi.fn();
        show = vi.fn();
        hide = vi.fn();
    };
}
vi.mock('@xterm/addon-fit', () => ({ FitAddon: addonMock() }));
vi.mock('@xterm/addon-search', () => ({ SearchAddon: addonMock() }));
vi.mock('@xterm/addon-web-links', () => ({ WebLinksAddon: addonMock() }));
vi.mock('@xterm/addon-unicode11', () => ({ Unicode11Addon: addonMock() }));
vi.mock('@/plugins/XtermSearchBarAddon', () => ({ SearchBarAddon: addonMock() }));
vi.mock('@/plugins/XtermScrollDownHelperAddon', () => ({ ScrollDownHelperAddon: addonMock() }));
vi.mock('@/state/server', () => ({
    ServerContext: {
        useStoreState: (selector: (state: any) => unknown) =>
            selector({
                server: { data: { id: 'test-server', containerText: 'Server', isTransferring: false } },
                socket: { connected: mocks.connected, instance: mocks.instance },
            }),
    },
}));
vi.mock('@/plugins/usePermissions', () => ({ usePermissions: () => [true] }));
vi.mock('@/reviactyl/elements/SpinnerOverlay', () => ({ default: () => null }));
vi.mock('react-i18next', () => ({ useTranslation: () => ({ t: (key: string) => key }) }));

let root: Root;
let container: HTMLDivElement;
let socket: EventEmitter & { send: ReturnType<typeof vi.fn> };

beforeEach(() => {
    Object.assign(globalThis, { IS_REACT_ACT_ENVIRONMENT: true });
    vi.useFakeTimers();
    mocks.terminals = [];
    mocks.connected = true;
    mocks.prepared = undefined;
    socket = Object.assign(new EventEmitter(), { send: vi.fn() });
    mocks.instance = socket;
    localStorage.setItem('test-server:command_history', '[]');
    container = document.createElement('div');
    document.body.appendChild(container);
    root = createRoot(container);
});

afterEach(async () => {
    await act(async () => root.unmount());
    container.remove();
    localStorage.removeItem('test-server:command_history');
    vi.useRealTimers();
    vi.restoreAllMocks();
});

describe('console terminal lifecycle', () => {
    it('displays the navigation preview before a socket exists and does not write it twice', async () => {
        mocks.prepared = ['initial snapshot'];
        mocks.connected = false;
        mocks.instance = null;
        await act(async () => root.render(<Console />));
        const terminal = mocks.terminals[0];
        expect(terminal.writeln.mock.calls.flat()).toEqual(['initial snapshot\u001b[0m']);
        expect(container.querySelector('input')?.disabled).toBe(true);

        mocks.instance = Object.assign(socket, { consolePreview: ['initial snapshot'] });
        await act(async () => root.render(<Console />));
        await act(async () => {
            socket.emit('auth success', SocketEvent.CONSOLE_HISTORY);
            socket.emit(SocketEvent.CONSOLE_HISTORY, ['initial snapshot', 'live history']);
        });
        expect(terminal.writeln.mock.calls.flat()).toEqual(['initial snapshot\u001b[0m', 'live history\u001b[0m']);
    });

    it('shows recent output until authenticated replay, and only requests logs on legacy connections', async () => {
        mocks.connected = false;
        Object.assign(socket, { consolePreview: ['snapshot'] });
        await act(async () => root.render(<Console />));
        const terminal = mocks.terminals[0];
        expect(terminal.writeln).toHaveBeenCalledWith('snapshot\u001b[0m');
        expect(container.querySelector('[role=status]')).toBeNull();
        expect(container.querySelector('input')?.disabled).toBe(true);
        expect(socket).toMatchObject({ requestInitialLogs: true });
        await act(async () => {
            socket.emit('auth success', SocketEvent.CONSOLE_HISTORY);
            socket.emit(SocketEvent.STATUS, 'running');
            socket.emit(SocketEvent.CONSOLE_HISTORY, ['snapshot', 'new']);
            socket.emit(SocketEvent.CONSOLE_OUTPUT, 'snapshot', true);
            socket.emit(SocketEvent.CONSOLE_OUTPUT, 'new', true);
            socket.emit(SocketEvent.CONSOLE_OUTPUT, 'live');
            socket.emit('auth success');
        });
        expect(terminal.write).not.toHaveBeenCalled();
        expect(terminal.clear).not.toHaveBeenCalled();
        expect(terminal.writeln.mock.calls.flat()).toEqual(['snapshot\u001b[0m', 'new\u001b[0m', 'live\u001b[0m']);
        expect(terminal.writeln).toHaveBeenLastCalledWith('live\u001b[0m');
        expect(socket.send).not.toHaveBeenCalled();
        await act(async () => {
            socket.emit('SOCKET_CLOSE');
            socket.emit('auth success');
        });
        expect(socket.send).toHaveBeenCalledExactlyOnceWith(SocketRequest.SEND_LOGS);
    });

    it('scrolls a large catch-up to the latest line without replaying the preview', async () => {
        mocks.connected = false;
        Object.assign(socket, { consolePreview: ['start'] });
        await act(async () => root.render(<Console />));
        const terminal = mocks.terminals[0];
        Object.assign(terminal, { rows: 12, buffer: { active: { baseY: 20 } }, scrollToLine: vi.fn() });
        terminal.write.mockImplementation((_: string, done?: () => void) => done?.());
        const lines = Array.from({ length: 30 }, (_, i) => String(i));
        socket.emit('auth success', SocketEvent.CONSOLE_HISTORY);
        socket.emit(SocketEvent.CONSOLE_HISTORY, ['start', ...lines]);
        expect(terminal.writeln).toHaveBeenCalledTimes(31);
        expect(terminal.scrollToLine).toHaveBeenCalledWith(8);
        await act(async () => vi.advanceTimersByTime(350));
        expect(terminal.scrollToLine).toHaveBeenLastCalledWith(20);
    });

    it('disposes the terminal and every loaded addon on unmount and cancels pending resize work', async () => {
        await act(async () => root.render(<Console />));
        const terminal = mocks.terminals[0];
        expect(terminal.addons).toHaveLength(6);
        terminal.addons[0].fit.mockClear();
        window.dispatchEvent(new Event('resize'));

        await act(async () => root.render(null));
        await act(async () => vi.runAllTimers());

        expect(terminal.dispose).toHaveBeenCalledTimes(1);
        terminal.addons.forEach((addon: any) => expect(addon.dispose).toHaveBeenCalledTimes(1));
        expect(terminal.addons[0].fit).not.toHaveBeenCalled();
        expect(socket.listenerCount(SocketEvent.CONSOLE_OUTPUT)).toBe(0);
    });

    it('opens a fresh working terminal on each return without retaining previous resize or socket listeners', async () => {
        const add = vi.spyOn(window, 'addEventListener');
        const remove = vi.spyOn(window, 'removeEventListener');
        for (let visit = 0; visit < 5; visit++) {
            await act(async () => root.render(<Console />));
            const terminal = mocks.terminals.at(-1);
            expect(terminal.element?.isConnected).toBe(true);
            expect(socket.send).toHaveBeenLastCalledWith(SocketRequest.SEND_LOGS);
            socket.emit(SocketEvent.CONSOLE_OUTPUT, `visit ${visit}\n`);
            expect(terminal.writeln).toHaveBeenLastCalledWith(`visit ${visit}\u001b[0m`);
            expect(socket.listenerCount(SocketEvent.CONSOLE_OUTPUT)).toBe(1);

            await act(async () => root.render(null));
            expect(terminal.dispose).toHaveBeenCalledTimes(1);
            expect(socket.listenerCount(SocketEvent.CONSOLE_OUTPUT)).toBe(0);
            const added = add.mock.calls.filter(([event]) => event === 'resize').length;
            const removed = remove.mock.calls.filter(([event]) => event === 'resize').length;
            expect(added - removed).toBe(0);
        }
    });

    it('keeps the same terminal across socket reconnects and disposes it after disconnecting', async () => {
        await act(async () => root.render(<Console />));
        const terminal = mocks.terminals.at(-1);
        mocks.connected = false;
        await act(async () => root.render(<Console />));
        expect(terminal.dispose).not.toHaveBeenCalled();
        mocks.connected = true;
        await act(async () => root.render(<Console />));
        expect(mocks.terminals).toHaveLength(1);
        socket.emit(SocketEvent.CONSOLE_OUTPUT, 'reconnected');
        expect(terminal.writeln).toHaveBeenLastCalledWith('reconnected\u001b[0m');
        mocks.connected = false;
        await act(async () => root.render(<Console />));
        await act(async () => root.render(null));
        expect(terminal.dispose).toHaveBeenCalledTimes(1);
    });

    it('creates a working terminal after StrictMode effect replay and disposes every created terminal', async () => {
        await act(async () =>
            root.render(
                <StrictMode>
                    <Console />
                </StrictMode>,
            ),
        );
        const live = mocks.terminals.filter((terminal) => terminal.dispose.mock.calls.length === 0);
        expect(live).toHaveLength(1);
        expect(live[0].element?.isConnected).toBe(true);
        socket.emit(SocketEvent.CONSOLE_OUTPUT, 'live after replay');
        expect(live[0].writeln).toHaveBeenLastCalledWith('live after replay\u001b[0m');
        await act(async () => root.render(null));
        mocks.terminals.forEach((terminal) => expect(terminal.dispose).toHaveBeenCalledTimes(1));
    });
});

const historyKey = 'test-server:command_history';
let input: HTMLInputElement;

const keyDown = async (key: string, options: KeyboardEventInit = {}) => {
    await act(async () => {
        input.dispatchEvent(new KeyboardEvent('keydown', { key, bubbles: true, ...options }));
    });
};

const history = () => JSON.parse(localStorage.getItem(historyKey)!);

describe('console command composition', () => {
    beforeEach(async () => {
        localStorage.setItem(historyKey, JSON.stringify(['say previous']));
        await act(async () => root.render(<Console />));
        input = container.querySelector('input')!;
        socket.send.mockClear();
    });
    it.each([
        { isComposing: true, keyCode: 13 },
        { isComposing: true, keyCode: 229 },
        { isComposing: false, keyCode: 229 },
    ])('preserves composing input for %o, then submits completed text once', async (options) => {
        input.value = 'say nihon';
        await keyDown('Enter', options);

        expect(socket.send).not.toHaveBeenCalled();
        expect(input.value).toBe('say nihon');
        expect(history()).toEqual(['say previous']);

        input.value = 'say 日本';
        await keyDown('Enter', { isComposing: false, keyCode: 13 });

        expect(socket.send).toHaveBeenCalledExactlyOnceWith('send command', 'say 日本');
        expect(input.value).toBe('');
        expect(history()).toEqual(['say 日本', 'say previous']);

        await keyDown('Enter');
        expect(socket.send).toHaveBeenCalledTimes(1);
        expect(history()).toEqual(['say 日本', 'say previous']);
        await keyDown('ArrowUp');
        expect(input.value).toBe('say 日本');
        await keyDown('ArrowUp');
        expect(input.value).toBe('say previous');
    });

    it('leaves IME arrow keys to composition without changing history navigation', async () => {
        input.value = 'say nihon';
        await keyDown('ArrowUp', { isComposing: true });
        await keyDown('ArrowDown', { keyCode: 229 });
        expect(input.value).toBe('say nihon');
        expect(history()).toEqual(['say previous']);
        expect(socket.send).not.toHaveBeenCalled();

        await keyDown('ArrowUp');
        expect(input.value).toBe('say previous');
        await keyDown('ArrowDown');
        expect(input.value).toBe('');
    });

    it('preserves the draft at both history boundaries', async () => {
        localStorage.setItem(historyKey, '[]');
        await act(async () => root.render(null));
        await act(async () => root.render(<Console />));
        input = container.querySelector('input')!;
        input.value = 'draft with no history';
        await keyDown('ArrowUp');
        expect(input.value).toBe('draft with no history');

        localStorage.setItem(historyKey, JSON.stringify(['say previous']));
        await act(async () => root.render(null));
        await act(async () => root.render(<Console />));
        input = container.querySelector('input')!;
        input.value = 'draft outside history';
        await keyDown('ArrowDown');
        expect(input.value).toBe('draft outside history');

        await keyDown('ArrowUp');
        expect(input.value).toBe('say previous');
        input.value = 'say edited oldest entry';
        await keyDown('ArrowUp');
        expect(input.value).toBe('say edited oldest entry');
    });
});

describe('console terminal keyboard shortcuts', () => {
    it('runs custom shortcuts on keydown and ignores keyup', async () => {
        await act(async () => root.render(<Console />));
        const terminal = mocks.terminals.at(-1);
        const handler = terminal.customKeyEventHandler!;
        const searchBar = terminal.addons[2];
        const copy = vi.fn().mockReturnValue(true);
        Object.defineProperty(document, 'execCommand', { configurable: true, value: copy });

        expect(handler(new KeyboardEvent('keyup', { key: 'c', ctrlKey: true }))).toBe(true);
        expect(handler(new KeyboardEvent('keyup', { key: 'f', ctrlKey: true }))).toBe(true);
        expect(handler(new KeyboardEvent('keyup', { key: 'c', metaKey: true }))).toBe(true);
        expect(handler(new KeyboardEvent('keyup', { key: 'f', metaKey: true }))).toBe(true);
        expect(handler(new KeyboardEvent('keyup', { key: 'Escape' }))).toBe(true);
        expect(copy).not.toHaveBeenCalled();
        expect(searchBar.show).not.toHaveBeenCalled();
        expect(searchBar.hide).not.toHaveBeenCalled();

        expect(handler(new KeyboardEvent('keydown', { key: 'c', ctrlKey: true }))).toBe(false);
        expect(handler(new KeyboardEvent('keydown', { key: 'f', ctrlKey: true }))).toBe(false);
        expect(handler(new KeyboardEvent('keydown', { key: 'c', metaKey: true }))).toBe(false);
        expect(handler(new KeyboardEvent('keydown', { key: 'f', metaKey: true }))).toBe(false);
        expect(handler(new KeyboardEvent('keydown', { key: 'Escape' }))).toBe(true);
        expect(copy).toHaveBeenCalledTimes(2);
        expect(searchBar.show).toHaveBeenCalledTimes(2);
        expect(searchBar.hide).toHaveBeenCalledOnce();
    });
});
