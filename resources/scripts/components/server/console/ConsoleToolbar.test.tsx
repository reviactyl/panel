import { act } from 'react';
import { createRoot, type Root } from 'react-dom/client';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import ConsoleToolbar, { type ConsoleActionResult } from './ConsoleToolbar';

vi.mock('react-i18next', () => ({ useTranslation: () => ({ t: (key: string) => key }) }));

const serverId = 'console-toolbar-test';
const savedKey = `${serverId}:saved_commands`;

let container: HTMLDivElement;
let root: Root;
let props: {
    serverId: string;
    canReuseCommands: boolean;
    history: string[];
    onInsertCommand: (command: string) => void;
    onClearHistory: () => void;
    fontSize: number;
    onFontSizeChange: (size: number) => void;
    onSearch: () => void;
    onCopyLogs: () => ConsoleActionResult;
    onDownloadLogs: () => ConsoleActionResult;
    onClearScreen: () => void;
};

const findButton = (value: string): HTMLButtonElement => {
    const button = Array.from(container.querySelectorAll('button')).find(
        (item) => item.getAttribute('aria-label') === value || item.textContent?.trim() === value,
    );
    if (!button) throw new Error(`Button not found: ${value}`);
    return button;
};

const click = async (value: string) => {
    await act(async () => findButton(value).click());
};

const fill = async (input: HTMLInputElement, value: string) => {
    await act(async () => {
        const setter = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value')?.set;
        setter?.call(input, value);
        input.dispatchEvent(new Event('input', { bubbles: true }));
    });
};

beforeEach(async () => {
    Object.assign(globalThis, { IS_REACT_ACT_ENVIRONMENT: true });
    localStorage.removeItem(savedKey);
    props = {
        serverId,
        canReuseCommands: true,
        history: ['say hello', 'list'],
        onInsertCommand: vi.fn<(command: string) => void>(),
        onClearHistory: vi.fn<() => void>(),
        fontSize: 12,
        onFontSizeChange: vi.fn<(size: number) => void>(),
        onSearch: vi.fn<() => void>(),
        onCopyLogs: vi.fn<() => ConsoleActionResult>(() => 'success'),
        onDownloadLogs: vi.fn<() => ConsoleActionResult>(() => 'success'),
        onClearScreen: vi.fn<() => void>(),
    };
    container = document.createElement('div');
    document.body.appendChild(container);
    root = createRoot(container);
    await act(async () => root.render(<ConsoleToolbar {...props} />));
});

afterEach(async () => {
    await act(async () => root.unmount());
    container.remove();
    localStorage.removeItem(savedKey);
});

describe('console toolbar', () => {
    it('lets users reuse a recent command without running it automatically', async () => {
        await click('history');
        await click('use-command: say hello');

        expect(props.onInsertCommand).toHaveBeenCalledExactlyOnceWith('say hello');
    });

    it('clears command history through the supplied handler', async () => {
        await click('history');
        await click('clear-history');

        expect(props.onClearHistory).toHaveBeenCalledOnce();
    });

    it('saves, inserts, and removes a command snippet', async () => {
        await act(async () => root.render(null));
        localStorage.setItem(savedKey, JSON.stringify([{ id: 'restart', label: 'Restart', command: 'restart' }]));
        await act(async () => root.render(<ConsoleToolbar {...props} />));
        await click('saved-commands');
        await click('use-command: Restart');
        expect(props.onInsertCommand).toHaveBeenCalledExactlyOnceWith('restart');

        await click('saved-commands');
        await click('delete-command: Restart');
        expect(JSON.parse(localStorage.getItem(savedKey) ?? '[]')).toEqual([]);
    });

    it('adds new saved commands from the form', async () => {
        await click('saved-commands');
        const inputs = Array.from(container.querySelectorAll('input'));
        const [nameInput, commandInput] = inputs;
        if (!nameInput || !commandInput) throw new Error('Saved command inputs were not rendered.');

        await fill(nameInput, 'Restart');
        await fill(commandInput, 'restart');
        await act(async () => {
            container.querySelector('form')?.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        });

        const saved = JSON.parse(localStorage.getItem(savedKey) ?? '[]');
        expect(saved).toHaveLength(1);
        expect(saved[0]).toMatchObject({ label: 'Restart', command: 'restart' });
    });

    it('runs the output tools and reports copy/download results', async () => {
        await click('copy-logs');
        expect(props.onCopyLogs).toHaveBeenCalledOnce();
        expect(container.textContent).toContain('logs-copied');

        await click('download-logs');
        expect(props.onDownloadLogs).toHaveBeenCalledOnce();
        expect(container.textContent).toContain('logs-downloaded');

        await click('clear-screen');
        expect(props.onClearScreen).toHaveBeenCalledOnce();
        expect(container.textContent).toContain('screen-cleared');
    });

    it('keeps output tools available while hiding command reuse without console permission', async () => {
        await act(async () => root.render(<ConsoleToolbar {...props} canReuseCommands={false} />));

        expect(container.querySelector('[aria-label="history"]')).toBeNull();
        expect(container.querySelector('[aria-label="saved-commands"]')).toBeNull();
        expect(findButton('copy-logs')).toBeTruthy();

        await click('copy-logs');
        expect(props.onCopyLogs).toHaveBeenCalledOnce();
    });

    it('clamps font size controls at the supported range', async () => {
        await click('increase-font-size');
        expect(props.onFontSizeChange).toHaveBeenCalledWith(13);

        await act(async () => root.render(<ConsoleToolbar {...props} fontSize={18} />));
        expect(findButton('increase-font-size').disabled).toBe(true);
    });
});
