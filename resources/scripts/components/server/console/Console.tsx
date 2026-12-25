import React, { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { SearchBarAddon } from '@/plugins/XtermSearchBarAddon';
import { ITerminalAddon, ITerminalOptions, ITheme, Terminal } from '@xterm/xterm';
import { FitAddon } from '@xterm/addon-fit';
import { SearchAddon } from '@xterm/addon-search';
import { WebLinksAddon } from '@xterm/addon-web-links';
import { Unicode11Addon } from '@xterm/addon-unicode11';
import { ScrollDownHelperAddon } from '@/plugins/XtermScrollDownHelperAddon';
import { ServerContext } from '@/state/server';
import { usePermissions } from '@/plugins/usePermissions';
import { debounce } from 'debounce';
import { usePersistedState } from '@/plugins/usePersistedState';
import { SocketEvent, SocketRequest } from '@/components/server/events';
import classNames from 'classnames';
import { ChevronDoubleRightIcon } from '@heroicons/react/solid';

import '@xterm/xterm/css/xterm.css';
import styles from './style.module.css';
import { useTranslation } from 'react-i18next';
import useTheme from '@/plugins/useTheme';
import { useRouteLoaderData } from 'react-router-dom';
import copyToClipboard from 'copy-to-clipboard';
import ConsoleToolbar, { type ConsoleActionResult } from './ConsoleToolbar';
import { readConsoleBuffer } from './consoleTools';
import type { PanelRouteData } from '@/routers/loadRouter';

const formatLine = (line: string) => line.replace(/(?:\r\n|\r|\n)$/im, '') + '\u001b[0m';

const theme: ITheme = {
    background: 'transparent',
};

const terminalProps: ITerminalOptions = {
    disableStdin: true,
    cursorStyle: 'underline',
    allowTransparency: true,
    fontSize: 12,
    fontFamily: 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace',
    allowProposedApi: true,
    theme: theme,
};

export default () => {
    const { t } = useTranslation('server/console');
    const containerText = ServerContext.useStoreState((state) => state.server.data?.containerText);
    const TERMINAL_PRELUDE = `\u001b[1m\u001b[33m${containerText} \u001b[0m`;
    const ref = useRef<HTMLDivElement>(null);
    const terminalRef = useRef<Terminal | null>(null);
    const fitAddonRef = useRef<FitAddon | null>(null);
    const searchBarRef = useRef<SearchBarAddon | null>(null);
    const commandInputRef = useRef<HTMLInputElement>(null);
    const historyDraftRef = useRef('');
    const renderedPreview = useRef<string[]>([]);
    const { dark, revision } = useTheme();
    const { connected, instance } = ServerContext.useStoreState((state) => state.socket);
    const [canSendCommands] = usePermissions(['control.console']);
    const serverId = ServerContext.useStoreState((state) => state.server.data!.id);
    const entry = useRouteLoaderData<PanelRouteData | null>('panel')?.serverEntry;
    const isTransferring = ServerContext.useStoreState((state) => state.server.data!.isTransferring);
    const [history, setHistory] = usePersistedState<string[]>(`${serverId}:command_history`, []);
    const [historyIndex, setHistoryIndex] = useState(-1);
    const [fontSize, setFontSize] = usePersistedState<number>(`${serverId}:console_font_size`, 12);
    const fontSizeValue = Number.isInteger(fontSize) ? Math.min(18, Math.max(10, fontSize as number)) : 12;

    const handleConsoleOutput = (line: string, prelude = false) =>
        terminalRef.current?.writeln((prelude ? TERMINAL_PRELUDE : '') + formatLine(line));

    const handleTransferStatus = (status: string) => {
        switch (status) {
            // Sent by either the source or target node if a failure occurs.
            case 'failure':
                terminalRef.current?.writeln(TERMINAL_PRELUDE + 'Transfer has failed.\u001b[0m');
                return;
        }
    };

    const handleDaemonErrorOutput = (line: string) =>
        terminalRef.current?.writeln(
            TERMINAL_PRELUDE + '\u001b[1m\u001b[41m' + line.replace(/(?:\r\n|\r|\n)$/im, '') + '\u001b[0m',
        );

    const handlePowerChangeEvent = (state: string) =>
        terminalRef.current?.writeln(TERMINAL_PRELUDE + 'Server marked as ' + state + '...\u001b[0m');

    const handleCommandKeyDown = (e: React.KeyboardEvent<HTMLInputElement>) => {
        if (e.nativeEvent.isComposing || e.nativeEvent.keyCode === 229) {
            return;
        }

        const commands = history ?? [];

        if (e.key === 'ArrowUp') {
            if (!commands.length) return;
            if (historyIndex === -1) historyDraftRef.current = e.currentTarget.value;

            const newIndex = Math.min(historyIndex + 1, commands.length - 1);
            if (newIndex === historyIndex) {
                e.preventDefault();
                return;
            }

            setHistoryIndex(newIndex);
            e.currentTarget.value = commands[newIndex] || '';
            e.preventDefault();
        }

        if (e.key === 'ArrowDown') {
            const newIndex = Math.max(historyIndex - 1, -1);
            if (newIndex === historyIndex) return;

            setHistoryIndex(newIndex);
            e.currentTarget.value = newIndex === -1 ? historyDraftRef.current : commands[newIndex] || '';
            e.preventDefault();
        }

        const command = e.currentTarget.value;
        if (e.key === 'Enter' && command.trim().length > 0) {
            const submitted = command.trim();
            setHistory((prev) => [submitted, ...(prev ?? []).filter((item) => item !== submitted)].slice(0, 50));
            setHistoryIndex(-1);
            historyDraftRef.current = '';

            void (instance && instance.send('send command', submitted));
            e.currentTarget.value = '';
        }
    };

    const insertCommand = (command: string) => {
        const input = commandInputRef.current;
        if (!input) return;

        input.value = command;
        input.focus();
        input.setSelectionRange(command.length, command.length);
        historyDraftRef.current = command;
        setHistoryIndex(-1);
    };

    const clearHistory = () => {
        setHistory([]);
        setHistoryIndex(-1);
        historyDraftRef.current = '';
    };

    const copyLogs = (): ConsoleActionResult => {
        const output = readConsoleBuffer(terminalRef.current);
        if (!output.trim()) return 'empty';

        try {
            return copyToClipboard(output) ? 'success' : 'failed';
        } catch {
            return 'failed';
        }
    };

    const downloadLogs = (): ConsoleActionResult => {
        const output = readConsoleBuffer(terminalRef.current);
        if (!output.trim()) return 'empty';

        try {
            const url = URL.createObjectURL(new Blob([output], { type: 'text/plain;charset=utf-8' }));
            const link = document.createElement('a');
            link.href = url;
            link.download = `${serverId}-console-${new Date().toISOString().replace(/[:.]/g, '-')}.log`;
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.setTimeout(() => URL.revokeObjectURL(url), 1000);

            return 'success';
        } catch {
            return 'failed';
        }
    };

    const clearScreen = () => terminalRef.current?.clear();


    useLayoutEffect(() => {
        const container = ref.current;
        if (!container) return;

        const terminal = new Terminal({ ...terminalProps, fontSize: fontSizeValue });
        const fitAddon = new FitAddon();
        const searchAddon = new SearchAddon();
        const searchBar = new SearchBarAddon(searchAddon);
        terminalRef.current = terminal;
        fitAddonRef.current = fitAddon;
        searchBarRef.current = searchBar;
        terminal.loadAddon(fitAddon);
        terminal.loadAddon(searchAddon);
        terminal.loadAddon(searchBar as unknown as ITerminalAddon);
        terminal.loadAddon(new WebLinksAddon());
        terminal.loadAddon(new Unicode11Addon());
        terminal.loadAddon(new ScrollDownHelperAddon());

        terminal.open(container);
        terminal.unicode.activeVersion = '11';
        fitAddon.fit();
        if (!connected && !isTransferring && entry?.server.id === serverId && entry.consolePreview) {
            renderedPreview.current = entry.consolePreview;
            renderedPreview.current.forEach((line) => handleConsoleOutput(line));
        }

        terminal.attachCustomKeyEventHandler((e: KeyboardEvent) => {
            if (e.type !== 'keydown') {
                return true;
            }

            if ((e.ctrlKey || e.metaKey) && e.key === 'c') {
                document.execCommand('copy');
                return false;
            } else if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                e.preventDefault();
                searchBar.show();
                return false;
            } else if (e.key === 'Escape') {
                searchBar.hide();
            }
            return true;
        });

        let lastY = 0;
        const handleTouchStart = (e: TouchEvent) => {
            lastY = e.touches[0]?.clientY ?? 0;
        };
        const handleTouchMove = (e: TouchEvent) => {
            const currentY = e.touches[0]?.clientY ?? lastY;
            const dy = lastY - currentY;
            lastY = currentY;
            const lines = Math.round(dy / (terminal.options.fontSize ?? 12));
            if (lines !== 0) terminal.scrollLines(lines);
            e.preventDefault();
        };
        const handleResize = debounce(() => fitAddon.fit(), 100);

        container.addEventListener('touchstart', handleTouchStart, { passive: true });
        container.addEventListener('touchmove', handleTouchMove, { passive: false });
        window.addEventListener('resize', handleResize);

        return () => {
            window.removeEventListener('resize', handleResize);
            handleResize.clear();
            container.removeEventListener('touchstart', handleTouchStart);
            container.removeEventListener('touchmove', handleTouchMove);
            terminalRef.current = null;
            fitAddonRef.current = null;
            searchBarRef.current = null;
            renderedPreview.current = [];
            terminal.dispose();
        };
    }, []);

    useEffect(() => {
        const terminal = terminalRef.current;
        const fitAddon = fitAddonRef.current;
        if (!terminal || !fitAddon) return;

        terminal.options.fontSize = fontSizeValue;
        fitAddon.fit();
    }, [fontSizeValue]);

    useEffect(() => {
        const styles = getComputedStyle(document.documentElement);
        // Xterm's alpha-color parser requires comma-separated RGB channels.
        const color = (name: string) => `rgb(${styles.getPropertyValue(name).trim().split(/\s+/).join(', ')})`;
        const foreground = color('--color-100');
        if (terminalRef.current) {
            terminalRef.current.options.theme = {
                background: color('--color-950'),
                foreground,
                cursor: foreground,
                selectionBackground: color('--color-primary'),
                selectionInactiveBackground: color('--color-primary'),
                selectionForeground: color('--foreground-primary'),
                ...(dark
                    ? {}
                    : {
                          black: '#18181b',
                          red: '#b91c1c',
                          green: '#166534',
                          yellow: '#854d0e',
                          blue: '#1d4ed8',
                          magenta: '#86198f',
                          cyan: '#155e75',
                          white: '#52525b',
                          brightBlack: '#52525b',
                          brightRed: '#b91c1c',
                          brightGreen: '#166534',
                          brightYellow: '#854d0e',
                          brightBlue: '#1d4ed8',
                          brightMagenta: '#86198f',
                          brightCyan: '#155e75',
                          brightWhite: '#18181b',
                      }),
            };
            terminalRef.current.options.minimumContrastRatio = 4.5;
        }
    }, [dark, revision]);

    useEffect(() => {
        const terminal = terminalRef.current;
        if (!instance || !terminal) return;

        let live = false;
        let waiting = false;
        let disposed = false;
        let frame = 0;
        let preview = renderedPreview.current;
        if (!preview.length && !connected && !isTransferring) {
            preview = instance.consolePreview ?? [];
            preview.forEach((line) => handleConsoleOutput(line));
        }

        const stopScroll = () => cancelAnimationFrame(frame);
        const scrollToLatest = (count: number) => {
            if (
                disposed ||
                count <= 4 ||
                !terminal.buffer.active.baseY ||
                window.matchMedia('(prefers-reduced-motion: reduce)').matches
            )
                return;
            const start = performance.now();
            const distance = Math.min(count, terminal.rows, terminal.buffer.active.baseY);
            const step = () => {
                const remaining = Math.max(0, 1 - (performance.now() - start) / 260);
                terminal.scrollToLine(terminal.buffer.active.baseY - Math.round(distance * remaining ** 3));
                if (remaining > 0) frame = requestAnimationFrame(step);
            };
            step();
        };

        const onHistory = (lines: string[]) => {
            waiting = false;
            const match = preview.length
                ? lines.findIndex((_, i) => preview.every((line, j) => lines[i + j] === line))
                : -1;
            const newCount = match < 0 ? lines.length : lines.length - match - preview.length;
            if (match === 0) {
                lines.slice(preview.length).forEach((line) => handleConsoleOutput(line));
            } else {
                const output = lines.map((line) => formatLine(line) + '\r\n').join('');
                // Restore older scrollback in the same write without resetting the terminal renderer.
                terminal.write((preview.length ? '\x1b[H\x1b[2J\x1b[3J' : '') + output);
            }
            if (preview.length && newCount > 4) terminal.write('\x1b[0m', () => scrollToLatest(newCount));
            preview = [];
        };

        const onAuthenticated = (replay?: string) => {
            if (live) return;
            live = true;
            instance.consolePreview = [];
            renderedPreview.current = [];
            waiting = replay === SocketEvent.CONSOLE_HISTORY;
            if (!isTransferring && (!waiting || !preview.length)) terminal.clear();
            if (!waiting) instance.send(SocketRequest.SEND_LOGS);
        };
        const onClose = () => {
            live = false;
            waiting = false;
            stopScroll();
        };

        const listeners = {
            'auth success': onAuthenticated,
            SOCKET_CLOSE: onClose,
            [SocketEvent.STATUS]: (state: string) => {
                if (!waiting || !preview.length) handlePowerChangeEvent(state);
            },
            [SocketEvent.CONSOLE_HISTORY]: onHistory,
            [SocketEvent.CONSOLE_OUTPUT]: (line: string, history?: boolean) => {
                if (!history) handleConsoleOutput(line);
            },
            [SocketEvent.INSTALL_OUTPUT]: handleConsoleOutput,
            [SocketEvent.TRANSFER_LOGS]: handleConsoleOutput,
            [SocketEvent.TRANSFER_STATUS]: handleTransferStatus,
            [SocketEvent.DAEMON_MESSAGE]: (line: string) => handleConsoleOutput(line, true),
            [SocketEvent.DAEMON_ERROR]: handleDaemonErrorOutput,
        };

        instance.requestInitialLogs = !isTransferring;
        Object.entries(listeners).forEach(([key, listener]) => instance.on(key, listener));
        if (connected) onAuthenticated();
        terminal.element?.addEventListener('wheel', stopScroll);
        terminal.element?.addEventListener('pointerdown', stopScroll);

        return () => {
            disposed = true;
            stopScroll();
            terminal.element?.removeEventListener('wheel', stopScroll);
            terminal.element?.removeEventListener('pointerdown', stopScroll);
            instance.requestInitialLogs = false;
            Object.entries(listeners).forEach(([key, listener]) => instance.removeListener(key, listener));
        };
    }, [instance, isTransferring]);

    return (
        <div dir='ltr' className={classNames(styles.terminal, 'relative')}>
            <div
                className={classNames(styles.container, styles.overflows_container, {
                    'rounded-b': !canSendCommands,
                })}
            >
                <div className={'h-full'}>
                    <div id={styles.terminal} ref={ref} />
                </div>
            </div>
            <ConsoleToolbar
                serverId={serverId}
                canReuseCommands={canSendCommands}
                history={history ?? []}
                onInsertCommand={insertCommand}
                onClearHistory={clearHistory}
                fontSize={fontSizeValue}
                onFontSizeChange={setFontSize}
                onSearch={() => searchBarRef.current?.show()}
                onCopyLogs={copyLogs}
                onDownloadLogs={downloadLogs}
                onClearScreen={clearScreen}
            />
            {canSendCommands && (
                <div className={classNames('relative', styles.overflows_container)}>
                    <input
                        ref={commandInputRef}
                        className={classNames('peer', styles.command_input)}
                        type={'text'}
                        placeholder={t('run-command')}
                        aria-label={'Console command input.'}
                        disabled={!instance || !connected}
                        onKeyDown={handleCommandKeyDown}
                        autoCorrect={'off'}
                        autoCapitalize={'none'}
                    />
                    <div
                        className={classNames(
                            'text-gray-100 peer-focus:text-gray-50 peer-focus:animate-pulse',
                            styles.command_icon,
                        )}
                    >
                        <ChevronDoubleRightIcon className={'w-4 h-4'} />
                    </div>
                </div>
            )}
        </div>
    );
};
