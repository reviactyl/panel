import type { Terminal } from '@xterm/xterm';

export const readConsoleBuffer = (terminal: Terminal | null): string => {
    const buffer = terminal?.buffer.active;
    if (!buffer) return '';

    const output: string[] = [];
    for (let index = 0; index < buffer.length; index++) {
        const line = buffer.getLine(index);
        if (!line) continue;

        if (output.length > 0 && !line.isWrapped) {
            output.push('\n');
        }

        output.push(line.translateToString(!buffer.getLine(index + 1)?.isWrapped));
    }

    return output.join('').replace(/\n+$/, '');
};
