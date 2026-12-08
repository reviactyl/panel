import { act, createElement, type ReactNode } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import {
    FaArrowDownAZ,
    FaArrowDownZA,
    FaArrowDown19,
    FaArrowDown91,
    FaArrowDownShortWide,
    FaArrowDownWideShort,
} from 'react-icons/fa6';
import { createRoot, type Root } from 'react-dom/client';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { getByRole, queryByRole } from '@testing-library/dom';
import { ServerContext } from '@/state/server';
import type { FileObject } from '@/api/server/files/loadDirectory';
import SelectFileCheckbox from './SelectFileCheckbox';
import FileManagerContainer from './FileManagerContainer';

const mocks = vi.hoisted(() => ({
    files: [] as FileObject[],
    grid: false,
    compress: vi.fn(),
    remove: vi.fn(),
    mutate: vi.fn(),
    load: vi.fn(),
}));
vi.mock('@/state/server', async () => {
    const { createContextStore } = await import('easy-peasy');
    const { default: files } = await import('@/state/server/files');
    return { ServerContext: createContextStore({ server: { data: { id: 'server', uuid: 'uuid' } }, files }) };
});
vi.mock('@/state/hooks', () => ({
    useStoreState: (selector: (state: unknown) => unknown) =>
        selector({ designify: { data: { fileLayout: mocks.grid ? 'grid' : 'list' } } }),
    useStoreActions: () => vi.fn(),
}));
vi.mock('easy-peasy', async (original) => ({
    ...(await original<typeof import('easy-peasy')>()),
    useStoreState: () => 'tar.gz',
}));
vi.mock('@/plugins/useFileManagerSwr', () => ({ default: () => ({ data: mocks.files, mutate: mocks.mutate }) }));
vi.mock('@/plugins/useFlash', () => ({ default: () => ({ clearFlashes: vi.fn(), clearAndAddHttpError: vi.fn() }) }));
vi.mock('@/api/server/files/compressFiles', () => ({ default: mocks.compress }));
vi.mock('@/api/server/files/deleteFiles', () => ({ default: mocks.remove }));
vi.mock('@/api/server/files/loadDirectory', () => ({ default: mocks.load }));
vi.mock('react-i18next', () => ({ useTranslation: () => ({ t: (key: string) => key }) }));
vi.mock('react-router-dom', () => ({
    useLocation: () => ({ hash: '' }),
    useNavigate: () => vi.fn(),
    NavLink: () => null,
}));
vi.mock('@/reviactyl/elements/Can', () => ({ default: ({ children }: { children: ReactNode }) => children }));
vi.mock('@/reviactyl/elements/ServerContentBlock', () => ({
    default: ({ children }: { children: ReactNode }) => children,
}));
vi.mock('@/reviactyl/elements/ErrorBoundary', () => ({ default: ({ children }: { children: ReactNode }) => children }));
vi.mock('@/reviactyl/ui/Card', () => ({ default: ({ children }: { children: ReactNode }) => <div>{children}</div> }));
vi.mock('@/reviactyl/elements/tooltip/Tooltip', () => ({
    default: ({ children }: { children: ReactNode }) => children,
}));
vi.mock('@/reviactyl/elements/dialog', () => ({
    Dialog: Object.assign(({ children }: { children: ReactNode }) => <div role='dialog'>{children}</div>, {
        Footer: ({ children }: { children: ReactNode }) => <div>{children}</div>,
    }),
}));
vi.mock('./RecycleBin', () => ({ default: () => null, RecycleBinRow: () => null }));
vi.mock('@/extensions/ExtensionSlot', () => ({ ExtensionSlot: () => null }));
vi.mock('./RecursiveFileRow', () => ({
    default: ({ file }: { file: { fullPath: string } }) => <div>{file.fullPath}</div>,
}));
vi.mock('./FileObjectRow', () => ({
    default: ({ file }: { file: FileObject }) => <SelectFileCheckbox name={file.name} />,
}));
vi.mock('./FileManagerBreadcrumbs', () => ({ default: ({ renderLeft }: { renderLeft: ReactNode }) => renderLeft }));
vi.mock('./NewDirectoryButton', () => ({ default: () => null }));
vi.mock('./UrlDownloadButton', () => ({ default: () => null }));
vi.mock('./FileManagerStatus', () => ({ default: () => null }));
vi.mock('./UploadButton', () => ({ default: () => null }));
vi.mock('./ImageViewerModal', () => ({ default: () => null }));
vi.mock('./VideoViewerModal', () => ({ default: () => null }));
vi.mock('./MoveFileModal', () => ({ default: () => null }));

const entries = (count: number) =>
    Array.from({ length: count }, (_, index) => ({
        name: `file-${index.toString().padStart(3, '0')}.txt`,
        key: `${index}`,
        isFile: true,
        size: count - index,
        modifiedAt: new Date(),
    })) as FileObject[];
let container: HTMLDivElement;
let root: Root;
beforeEach(() => {
    Object.assign(globalThis, { IS_REACT_ACT_ENVIRONMENT: true });
    vi.clearAllMocks();
    mocks.compress.mockResolvedValue(undefined);
    mocks.remove.mockResolvedValue(undefined);
    mocks.mutate.mockResolvedValue(undefined);
    mocks.load.mockResolvedValue([]);
    mocks.files = entries(251);
    mocks.grid = false;
    container = document.createElement('div');
    document.body.append(container);
    root = createRoot(container);
});
afterEach(async () => {
    await act(async () => root.unmount());
    container.remove();
    vi.useRealTimers();
});
const render = async () => {
    await act(async () =>
        root.render(
            <ServerContext.Provider>
                <FileManagerContainer />
            </ServerContext.Provider>,
        ),
    );
};
const selectAll = () => container.querySelector<HTMLInputElement>('input[type="checkbox"]')!;
const rows = () => Array.from(container.querySelectorAll<HTMLInputElement>('input[name="selectedFiles"]'));
const click = async (element: HTMLElement) => {
    await act(async () => element.click());
};
const action = (label: string) => container.querySelector<HTMLButtonElement>(`button[aria-label="${label}"]`)!;

describe('file sort indicators and order', () => {
    it.each([
        { column: 'name', ascending: ['alpha.txt', 'middle.txt', 'zebra.txt'], icons: [FaArrowDownAZ, FaArrowDownZA] },
        { column: 'size', ascending: ['zebra.txt', 'alpha.txt', 'middle.txt'], icons: [FaArrowDown19, FaArrowDown91] },
        {
            column: 'date',
            ascending: ['middle.txt', 'zebra.txt', 'alpha.txt'],
            icons: [FaArrowDownShortWide, FaArrowDownWideShort],
        },
    ])(
        'keeps $column glyphs upright and matches both directions in list and grid',
        async ({ column, ascending, icons }) => {
            mocks.files = entries(3).map((file, index) => ({
                ...file,
                name: ['zebra.txt', 'alpha.txt', 'middle.txt'][index]!,
                size: [1, 2, 3][index]!,
                modifiedAt: new Date([2000, 3000, 1000][index]!),
            }));
            await render();
            let button = getByRole(container, 'button', { name: column });
            // Size is the initial active column; switching to another starts ascending.
            if (column !== 'size') await click(button);
            for (const [index, expected] of [ascending, [...ascending].reverse()].entries()) {
                mocks.grid = false;
                await render();
                button = getByRole(container, 'button', { name: column });
                if (index) await click(button);
                for (const grid of [false, true]) {
                    mocks.grid = grid;
                    await render();
                    expect(rows().map((row) => row.value)).toEqual(expected);
                    expectColumnHeaders(!grid);
                    if (grid) continue;
                    const expectedSvg = document.createElement('div');
                    expectedSvg.innerHTML = renderToStaticMarkup(createElement(icons[index]!));
                    expect(button.querySelector('svg')?.innerHTML).toBe(expectedSvg.querySelector('svg')!.innerHTML);
                    expect(button.querySelector('[class*="rotate"], [style*="transform"]')).toBeNull();
                }
            }
            mocks.grid = false;
            await render();
            await click(getByRole(container, 'button', { name: column === 'name' ? 'date' : 'name' }));
            button = getByRole(container, 'button', { name: column });
            await click(button);
            expect(rows().map((row) => row.value)).toEqual(ascending);
            await click(selectAll());
            await click(action('archive-as'));
            expect(mocks.compress).toHaveBeenCalledExactlyOnceWith('uuid', '/', ascending, 'tar.gz');
        },
    );
});

describe('visible file bulk selection', () => {
    it.each([false, true])('identifies individual files by accessible name (grid: %s)', async (grid) => {
        mocks.grid = grid;
        mocks.files = entries(3).map((file, index) => ({
            ...file,
            name: ['server.properties', 'world backup.zip', '日本語 & settings.txt'][index]!,
        }));
        await render();

        for (const file of mocks.files) {
            const checkbox = getByRole<HTMLInputElement>(container, 'checkbox', { name: file.name });
            expect(checkbox.value).toBe(file.name);
            await click(checkbox);
            expect(checkbox.checked).toBe(true);
        }
        expect(getByRole(container, 'checkbox', { name: 'strings:select_all' })).toBe(selectAll());
        await click(action('archive-as'));
        expect(mocks.compress).toHaveBeenCalledExactlyOnceWith(
            'uuid',
            '/',
            mocks.files.map((file) => file.name),
            'tar.gz',
        );
    });

    it('renders one named select-all control without hiding it at a breakpoint', async () => {
        await render();
        expect(selectAll().className).not.toMatch(/(?:^|\s)(?:\S+:)?hidden(?:\s|$)/);
        const controls = container.querySelectorAll('input[aria-label="strings:select_all"]');
        expect(controls).toHaveLength(1);
        expect(selectAll()).toBe(controls[0]);
    });

    it.each([
        { count: 2, grid: false },
        { count: 250, grid: false },
        { count: 251, grid: false },
        { count: 251, grid: true },
    ])('archives only displayed rows ($count entries, grid: $grid)', async ({ count, grid }) => {
        mocks.grid = grid;
        mocks.files = entries(count);
        await render();
        const visible = rows().map((row) => row.value);
        expect(visible).toHaveLength(Math.min(count, 250));
        await click(selectAll());
        expect(selectAll().checked).toBe(true);
        expect(rows().every((row) => row.checked)).toBe(true);
        await click(action('archive-as'));
        expect(mocks.compress).toHaveBeenCalledExactlyOnceWith('uuid', '/', visible, 'tar.gz');
        if (count > 250) expect(mocks.compress.mock.calls[0]![2]).not.toContain('file-000.txt');
    });

    it('allows deselecting every selected row and uses the remaining selection for delete', async () => {
        await render();
        await click(selectAll());
        const omitted = rows()[0]!;
        await click(omitted);
        expect(selectAll().checked).toBe(false);
        const visible = rows()
            .filter((row) => row.checked)
            .map((row) => row.value);
        expect(visible).toHaveLength(249);
        await click(action('delete'));
        await click(
            Array.from(container.querySelectorAll('button')).find(
                (button) => button.textContent === 'server/files:delete',
            )!,
        );
        expect(mocks.remove).toHaveBeenCalledExactlyOnceWith('uuid', '/', visible, false);
        expect(visible).not.toContain(omitted.value);
        expect(visible).not.toContain('file-000.txt');
    });

    it('requires a second permanent deletion confirmation and can go back', async () => {
        await render();
        await click(rows()[0]!);
        await click(action('delete'));
        const textButton = (text: string) =>
            Array.from(container.querySelectorAll('button')).find((button) => button.textContent === text)!;
        await click(textButton('permanent'));
        expect(container.textContent).toContain('irreversible');
        expect(mocks.remove).not.toHaveBeenCalled();
        await click(textButton('back'));
        expect(container.textContent).toContain('delete-message');
        expect(mocks.remove).not.toHaveBeenCalled();
        await click(textButton('permanent'));
        await click(textButton('permanent'));
        expect(mocks.remove).toHaveBeenCalledExactlyOnceWith('uuid', '/', [rows()[0]!.value], true);
    });

    it('clears all selections when toggled off', async () => {
        await render();
        await click(selectAll());
        await click(selectAll());
        expect(rows().some((row) => row.checked)).toBe(false);
        expect(action('delete')).toBeNull();
    });

    it('removes selections that move beyond the display limit after a refresh', async () => {
        await render();
        await click(selectAll());
        const hidden = mocks.files.find((file) => file.name === rows().at(-1)!.value)!;
        const remaining = rows()
            .map((row) => row.value)
            .filter((name) => name !== hidden.name);
        mocks.files = [{ ...hidden, key: 'new-file', name: 'new-file.txt', size: 0 }, ...[...mocks.files].reverse()];
        expect(mocks.files[250]).toBe(hidden);
        await render();
        expect(rows().map((row) => row.value)).not.toContain(hidden.name);
        expect(
            rows()
                .filter((row) => row.checked)
                .map((row) => row.value),
        ).toEqual(remaining);
        await click(action('archive-as'));
        expect(mocks.compress).toHaveBeenCalledExactlyOnceWith('uuid', '/', remaining, 'tar.gz');
        expect(mocks.compress.mock.calls[0]![2]).not.toContain(hidden.name);
    });

    it('disables select-all for an empty directory', async () => {
        mocks.files = [];
        await render();
        expect(selectAll().checked).toBe(false);
        expect(selectAll().disabled).toBe(true);
    });

    it('clears selection while recursive search replaces selectable rows', async () => {
        await render();
        await click(selectAll());
        vi.useFakeTimers();
        const input = container.querySelector<HTMLInputElement>('input[type="text"]')!;
        await act(async () => {
            Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value')!.set!.call(input, 'match');
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });
        await act(async () => vi.advanceTimersByTime(300));
        expect(rows()).toHaveLength(0);
        expect(selectAll().disabled).toBe(true);
        expect(action('delete')).toBeNull();
    });
});

const setSearch = async (value: string) => {
    const input = container.querySelector<HTMLInputElement>('input[type="text"]')!;
    await act(async () => {
        Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value')!.set!.call(input, value);
        input.dispatchEvent(new Event('input', { bubbles: true }));
    });
    await act(async () => vi.advanceTimersByTime(300));
};
const expectColumnHeaders = (visible: boolean) => {
    for (const name of ['name', 'size', 'date']) {
        const button = queryByRole(container, 'button', { name });
        if (visible) expect(button).not.toBeNull();
        else expect(button).toBeNull();
    }
};

describe('file column headers', () => {
    it('omits List column headers in Grid while retaining selection and bulk actions', async () => {
        mocks.grid = true;
        mocks.files = entries(3);
        await render();
        expectColumnHeaders(false);
        await click(selectAll());
        expect(rows().every((row) => row.checked)).toBe(true);
        await click(action('archive-as'));
        expect(mocks.compress).toHaveBeenCalledExactlyOnceWith(
            'uuid',
            '/',
            ['file-002.txt', 'file-001.txt', 'file-000.txt'],
            'tar.gz',
        );
        mocks.grid = false;
        await render();
        expectColumnHeaders(true);
    });

    it.each([false, true])(
        'omits column headers throughout recursive search and restores the active view (grid: %s)',
        async (grid) => {
            mocks.grid = grid;
            mocks.files = entries(3);
            let finishSearch!: (files: FileObject[]) => void;
            mocks.load.mockReturnValueOnce(new Promise<FileObject[]>((resolve) => (finishSearch = resolve)));
            await render();
            expectColumnHeaders(!grid);
            vi.useFakeTimers();
            await setSearch('match');
            expect(mocks.load).toHaveBeenCalledWith('uuid', '/', expect.any(AbortSignal));
            expectColumnHeaders(false);
            expect(rows()).toHaveLength(0);
            await act(async () => finishSearch([]));
            expect(container.textContent).toContain('no-results');
            expectColumnHeaders(false);
            await setSearch('');
            expectColumnHeaders(!grid);
            expect(rows()).toHaveLength(3);
        },
    );
});

describe('incomplete recursive file searches', () => {
    it.each([249, 250, 251])('distinguishes complete and truncated searches with %s matches', async (count) => {
        mocks.load.mockResolvedValue(entries(count));
        await render();
        vi.useFakeTimers();
        await setSearch('file-');

        expect(container.textContent?.includes('search.truncated')).toBe(count > 250);
        expect(container.textContent).not.toContain('search.incomplete');
        expect(container.textContent).toContain('/file-000.txt');
        expect(container.textContent).toContain(`/file-${Math.min(count, 250) - 1}.txt`);
        expect(container.textContent).not.toContain('/file-250.txt');

        if (count > 250) {
            await click(getByRole(container, 'button', { name: 'search.refine' }));
            const input = getByRole<HTMLInputElement>(container, 'textbox', { name: 'search.placeholder' });
            expect(document.activeElement).toBe(input);
            expect(input.selectionStart).toBe(0);
            expect(input.selectionEnd).toBe(input.value.length);
            await setSearch('file-250');
            expect(container.textContent).toContain('/file-250.txt');
            expect(queryByRole(container, 'status')).toBeNull();
        }
        await setSearch('');
        expect(queryByRole(container, 'status')).toBeNull();
    });

    it.each([false, true])('checks descendants after exactly 250 matches (extra match: %s)', async (extra) => {
        mocks.load.mockImplementation(async (_uuid, directory) =>
            directory === '/'
                ? [...entries(250), { name: 'nested', isFile: false }]
                : [{ name: extra ? 'file-extra.txt' : 'other.txt', isFile: true }],
        );
        await render();
        vi.useFakeTimers();
        await setSearch('file-');
        expect(mocks.load).toHaveBeenCalledWith('uuid', '/nested', expect.any(AbortSignal));
        expect(container.textContent?.includes('search.truncated')).toBe(extra);
        expect(container.textContent).toContain('/file-249.txt');
    });

    it('preserves independent failure and truncation warnings with successful matches', async () => {
        mocks.load.mockImplementation(async (_uuid, directory) => {
            if (directory === '/')
                return [
                    { name: 'blocked', isFile: false },
                    { name: 'accessible', isFile: false },
                ];
            if (directory === '/blocked') throw new Error('Directory unavailable');
            return entries(251);
        });
        await render();
        vi.useFakeTimers();
        await setSearch('file-');
        expect(container.textContent).toContain('search.incomplete');
        expect(container.textContent).toContain('search.truncated');
        expect(container.textContent).toContain('/accessible/file-249.txt');
        expect(container.textContent).not.toContain('/accessible/file-250.txt');

        await setSearch('file-250');
        expect(container.textContent).toContain('/accessible/file-250.txt');
        expect(container.textContent).toContain('search.incomplete');
        expect(container.textContent).not.toContain('search.truncated');
        mocks.load.mockResolvedValue(entries(251));
        await setSearch('file-');
        expect(container.textContent).toContain('search.truncated');
        expect(container.textContent).not.toContain('search.incomplete');
    });

    it.each([false, true])(
        'shows failed listings without losing successful matches (has match: %s)',
        async (hasMatch) => {
            mocks.load.mockImplementation(async (_uuid, directory) => {
                if (directory === '/')
                    return [
                        { name: 'blocked', isFile: false },
                        { name: 'accessible', isFile: false },
                    ];
                if (directory === '/blocked') throw new Error('Directory unavailable');
                return hasMatch ? [{ name: 'match.txt', isFile: true }] : [];
            });
            await render();
            vi.useFakeTimers();
            await setSearch('match');

            expect(getByRole(container, 'status').textContent).toContain('search.incomplete');
            expect(container.textContent).not.toContain('no-results');
            expect(container.textContent?.includes('/accessible/match.txt')).toBe(hasMatch);
            expect(mocks.load).toHaveBeenCalledWith('uuid', '/accessible', expect.any(AbortSignal));

            mocks.load.mockResolvedValue([]);
            await setSearch('another');
            expect(queryByRole(container, 'status')).toBeNull();
            expect(container.textContent).toContain('no-results');
            await setSearch('');
            expect(queryByRole(container, 'status')).toBeNull();
        },
    );

    it('reports a failed root listing and clears the warning when search is cleared', async () => {
        mocks.load.mockRejectedValue(new Error('Root unavailable'));
        await render();
        vi.useFakeTimers();
        await setSearch('match');
        expect(getByRole(container, 'status').textContent).toContain('search.incomplete');
        expect(container.textContent).not.toContain('no-results');
        await setSearch('');
        expect(queryByRole(container, 'status')).toBeNull();
    });

    it('does not display errors from a cancelled search', async () => {
        let fail!: (reason: Error) => void;
        mocks.load.mockReturnValueOnce(new Promise((_resolve, reject) => (fail = reject)));
        await render();
        vi.useFakeTimers();
        await setSearch('match');
        await setSearch('');
        await act(async () => fail(new Error('Cancelled listing')));
        expect(queryByRole(container, 'status')).toBeNull();
    });
});
