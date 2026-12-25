import type { Terminal } from '@xterm/xterm';

export const readConsoleBuffer = (terminal: Terminal | null): string => {
    const buffer = terminal?.buffer.active;
    if (!buffer) return '';

    const lines: string[] = [];
    for (let index = 0; index < buffer.length; index++) {
        lines.push(buffer.getLine(index)?.translateToString(true) ?? '');
    }

    return lines.join('\n').replace(/\n+$/, '');
};
