import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { usePersistedState } from '@/plugins/usePersistedState';

export type ConsoleActionResult = 'success' | 'empty' | 'failed';

interface SavedConsoleCommand {
    id: string;
    label: string;
    command: string;
}

interface Props {
    serverId: number | string;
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
}

const buttonClassName =
    'inline-flex items-center justify-center rounded-md border border-gray-700 bg-gray-900 px-2.5 py-1.5 text-xs font-medium text-gray-200 transition-colors hover:bg-gray-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-40';

const inputClassName =
    'min-w-0 rounded-md border border-gray-700 bg-gray-950 px-2.5 py-2 text-sm text-gray-100 placeholder:text-gray-500 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';

export default function ConsoleToolbar({
    serverId,
    canReuseCommands,
    history,
    onInsertCommand,
    onClearHistory,
    fontSize,
    onFontSizeChange,
    onSearch,
    onCopyLogs,
    onDownloadLogs,
    onClearScreen,
}: Props) {
    const { t } = useTranslation('server/console');
    const [savedCommands, setSavedCommands] = usePersistedState<SavedConsoleCommand[]>(
        `${serverId}:saved_commands`,
        [],
    );
    const [showHistory, setShowHistory] = useState(false);
    const [showSaved, setShowSaved] = useState(false);
    const [commandName, setCommandName] = useState('');
    const [command, setCommand] = useState('');
    const [feedback, setFeedback] = useState<{ message: string; error: boolean } | null>(null);

    const isSavedCommand = (item: unknown): item is SavedConsoleCommand =>
        typeof item === 'object' &&
        item !== null &&
        'id' in item &&
        typeof item.id === 'string' &&
        'label' in item &&
        typeof item.label === 'string' &&
        'command' in item &&
        typeof item.command === 'string';

    const commands = (savedCommands ?? []).filter(isSavedCommand);

    const showActionFeedback = (action: 'copy' | 'download', result: ConsoleActionResult) => {
        const message =
            result === 'empty'
                ? 'logs-empty'
                : result === 'success'
                  ? action === 'copy'
                      ? 'logs-copied'
                      : 'logs-downloaded'
                  : action === 'copy'
                    ? 'logs-copy-failed'
                    : 'logs-download-failed';
        setFeedback({ message: t(message), error: result !== 'success' });
    };

    const saveCommand = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const label = commandName.trim();
        const value = command.trim();
        if (!label || !value || commands.length >= 20) return;

        const saved: SavedConsoleCommand = {
            id: `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
            label,
            command: value,
        };
        setSavedCommands((current) =>
            [
                saved,
                ...(current ?? []).filter(
                    (item): item is SavedConsoleCommand =>
                        isSavedCommand(item) && (item.label !== label || item.command !== value),
                ),
            ].slice(0, 20),
        );
        setCommandName('');
        setCommand('');
    };

    const useCommand = (value: string) => {
        onInsertCommand(value);
        setShowHistory(false);
        setShowSaved(false);
    };

    return (
        <div className='mb-2 border-b border-gray-800 pb-2'>
            <div className='flex flex-wrap items-center justify-between gap-2'>
                <div className='flex flex-wrap gap-1.5'>
                    <button
                        type='button'
                        className={buttonClassName}
                        onClick={onSearch}
                        aria-label={t('search-console')}
                    >
                        {t('search-console')}
                    </button>
                    {canReuseCommands && (
                        <>
                            <button
                                type='button'
                                className={buttonClassName}
                                onClick={() => {
                                    setShowHistory((current) => !current);
                                    setShowSaved(false);
                                }}
                                aria-label={t('history')}
                                aria-expanded={showHistory}
                            >
                                {t('history')} ({history.length})
                            </button>
                            <button
                                type='button'
                                className={buttonClassName}
                                onClick={() => {
                                    setShowSaved((current) => !current);
                                    setShowHistory(false);
                                }}
                                aria-label={t('saved-commands')}
                                aria-expanded={showSaved}
                            >
                                {t('saved-commands')} ({commands.length})
                            </button>
                        </>
                    )}
                </div>
                <div className='flex flex-wrap items-center gap-1.5'>
                    <button
                        type='button'
                        className={buttonClassName}
                        onClick={() => showActionFeedback('copy', onCopyLogs())}
                        aria-label={t('copy-logs')}
                    >
                        {t('copy-logs')}
                    </button>
                    <button
                        type='button'
                        className={buttonClassName}
                        onClick={() => showActionFeedback('download', onDownloadLogs())}
                        aria-label={t('download-logs')}
                    >
                        {t('download-logs')}
                    </button>
                    <button
                        type='button'
                        className={buttonClassName}
                        onClick={() => {
                            onClearScreen();
                            setFeedback({ message: t('screen-cleared'), error: false });
                        }}
                        aria-label={t('clear-screen')}
                    >
                        {t('clear-screen')}
                    </button>
                    <span className='px-1 text-xs tabular-nums text-gray-400' aria-label={t('font-size')}>
                        {fontSize}px
                    </span>
                    <button
                        type='button'
                        className={buttonClassName}
                        onClick={() => onFontSizeChange(Math.max(10, fontSize - 1))}
                        disabled={fontSize <= 10}
                        aria-label={t('decrease-font-size')}
                    >
                        A−
                    </button>
                    <button
                        type='button'
                        className={buttonClassName}
                        onClick={() => onFontSizeChange(Math.min(18, fontSize + 1))}
                        disabled={fontSize >= 18}
                        aria-label={t('increase-font-size')}
                    >
                        A+
                    </button>
                </div>
            </div>

            {feedback && (
                <p
                    className={feedback.error ? 'mt-2 text-xs text-danger-text' : 'mt-2 text-xs text-gray-400'}
                    role={feedback.error ? 'alert' : 'status'}
                >
                    {feedback.message}
                </p>
            )}

            {canReuseCommands && showHistory && (
                <section
                    className='mt-2 rounded-md border border-gray-800 bg-gray-900/70 p-3'
                    aria-label={t('history')}
                >
                    <div className='mb-2 flex items-center justify-between gap-2'>
                        <h3 className='text-xs font-semibold text-gray-200'>{t('history')}</h3>
                        <button
                            type='button'
                            className={buttonClassName}
                            onClick={onClearHistory}
                            disabled={history.length === 0}
                            aria-label={t('clear-history')}
                        >
                            {t('clear-history')}
                        </button>
                    </div>
                    {history.length === 0 ? (
                        <p className='text-xs text-gray-400'>{t('no-command-history')}</p>
                    ) : (
                        <div className='grid gap-1 sm:grid-cols-2'>
                            {history.slice(0, 12).map((item, index) => (
                                <button
                                    key={`${item}-${index}`}
                                    type='button'
                                    className='min-w-0 rounded-md px-2 py-1.5 text-left text-xs text-gray-300 transition-colors hover:bg-gray-800 focus-visible:outline-2 focus-visible:outline-primary'
                                    onClick={() => useCommand(item)}
                                    aria-label={`${t('use-command')}: ${item}`}
                                >
                                    <code className='block truncate'>{item}</code>
                                </button>
                            ))}
                        </div>
                    )}
                </section>
            )}

            {canReuseCommands && showSaved && (
                <section
                    className='mt-2 rounded-md border border-gray-800 bg-gray-900/70 p-3'
                    aria-label={t('saved-commands')}
                >
                    <div className='mb-2 flex flex-wrap items-center justify-between gap-2'>
                        <h3 className='text-xs font-semibold text-gray-200'>{t('saved-commands')}</h3>
                        <p className='text-xs text-gray-500'>{t('saved-command-limit')}</p>
                    </div>
                    <form
                        className='mb-3 grid gap-2 sm:grid-cols-[minmax(8rem,0.8fr)_minmax(12rem,1.5fr)_auto]'
                        onSubmit={saveCommand}
                    >
                        <input
                            className={inputClassName}
                            value={commandName}
                            onChange={(event) => setCommandName(event.currentTarget.value)}
                            placeholder={t('command-name')}
                            aria-label={t('command-name')}
                            maxLength={40}
                            required
                        />
                        <input
                            className={inputClassName}
                            value={command}
                            onChange={(event) => setCommand(event.currentTarget.value)}
                            placeholder={t('command')}
                            aria-label={t('command')}
                            maxLength={500}
                            required
                        />
                        <button
                            type='submit'
                            className={buttonClassName}
                            disabled={!commandName.trim() || !command.trim() || commands.length >= 20}
                        >
                            {t('save-command')}
                        </button>
                    </form>
                    {commands.length === 0 ? (
                        <p className='text-xs text-gray-400'>{t('no-saved-commands')}</p>
                    ) : (
                        <div className='grid gap-1 sm:grid-cols-2'>
                            {commands.map((item) => (
                                <div
                                    key={item.id}
                                    className='flex min-w-0 items-center gap-2 rounded-md bg-gray-950/60 px-2 py-2'
                                >
                                    <button
                                        type='button'
                                        className='min-w-0 flex-1 text-left text-xs text-gray-200 hover:text-white'
                                        onClick={() => useCommand(item.command)}
                                        aria-label={`${t('use-command')}: ${item.label}`}
                                    >
                                        <span className='block truncate font-medium'>{item.label}</span>
                                        <code className='block truncate text-gray-500'>{item.command}</code>
                                    </button>
                                    <button
                                        type='button'
                                        className={buttonClassName}
                                        onClick={() =>
                                            setSavedCommands((current) =>
                                                (current ?? []).filter(
                                                    (saved): saved is SavedConsoleCommand =>
                                                        isSavedCommand(saved) && saved.id !== item.id,
                                                ),
                                            )
                                        }
                                        aria-label={`${t('delete-command')}: ${item.label}`}
                                    >
                                        {t('delete-command')}
                                    </button>
                                </div>
                            ))}
                        </div>
                    )}
                </section>
            )}
        </div>
    );
}
