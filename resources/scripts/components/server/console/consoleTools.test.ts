import { describe, expect, it, vi } from 'vitest';
import type { Terminal } from '@xterm/xterm';
import { readConsoleBuffer } from './consoleTools';

describe('readConsoleBuffer', () => {
    it('returns the active terminal scrollback as plain text', () => {
        const lines = [
            { text: 'Server started', isWrapped: false },
            { text: 'Player joined', isWrapped: false },
            { text: '', isWrapped: false },
        ];
        const terminal = {
            buffer: {
                active: {
                    length: lines.length,
                    getLine: (index: number) => {
                        const line = lines[index];
                        if (!line) return undefined;

                        return {
                            isWrapped: line.isWrapped,
                            translateToString: vi.fn(() => line.text),
                        };
                    },
                },
            },
        } as unknown as Terminal;

        expect(readConsoleBuffer(terminal)).toBe('Server started\nPlayer joined');
    });

    it('joins soft-wrapped rows without inserting a newline', () => {
        const lines = [
            { text: 'This log line fills the', isWrapped: false },
            { text: 'terminal and continues', isWrapped: true },
            { text: 'A separate log line', isWrapped: false },
        ];
        const terminal = {
            buffer: {
                active: {
                    length: lines.length,
                    getLine: (index: number) => {
                        const line = lines[index];
                        if (!line) return undefined;

                        return {
                            isWrapped: line.isWrapped,
                            translateToString: vi.fn((trimRight: boolean) =>
                                trimRight ? line.text.trimEnd() : line.text,
                            ),
                        };
                    },
                },
            },
        } as unknown as Terminal;

        expect(readConsoleBuffer(terminal)).toBe('This log line fills theterminal and continues\nA separate log line');
    });

    it('returns an empty string when there is no terminal buffer', () => {
        expect(readConsoleBuffer(null)).toBe('');
    });
});
