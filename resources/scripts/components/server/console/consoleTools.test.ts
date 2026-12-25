import { describe, expect, it, vi } from 'vitest';
import type { Terminal } from '@xterm/xterm';
import { readConsoleBuffer } from './consoleTools';

describe('readConsoleBuffer', () => {
    it('returns the active terminal scrollback as plain text', () => {
        const lines = ['Server started', 'Player joined', ''];
        const terminal = {
            buffer: {
                active: {
                    length: lines.length,
                    getLine: (index: number) => ({ translateToString: vi.fn(() => lines[index]) }),
                },
            },
        } as unknown as Terminal;

        expect(readConsoleBuffer(terminal)).toBe('Server started\nPlayer joined');
    });

    it('returns an empty string when there is no terminal buffer', () => {
        expect(readConsoleBuffer(null)).toBe('');
    });
});
