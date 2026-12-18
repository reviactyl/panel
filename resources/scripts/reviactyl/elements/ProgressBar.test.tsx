import { act } from 'react';
import { createRoot } from 'react-dom/client';
import { createStore, StoreProvider } from 'easy-peasy';
import { expect, it, vi } from 'vitest';
import progress from '@/state/progress';
import ProgressBar, { PROGRESS_DELAY } from './ProgressBar';

it('shows progress only after a sustained wait and keeps it visible until overlapping requests finish', async () => {
    vi.stubGlobal('IS_REACT_ACT_ENVIRONMENT', true);
    vi.useFakeTimers();
    const store = createStore({ progress });
    const { startContinuous, setComplete } = store.getActions().progress;
    const container = document.createElement('div');
    const root = createRoot(container);
    const render = (navigating: boolean) =>
        root.render(
            <StoreProvider store={store}>
                <ProgressBar navigating={navigating} />
            </StoreProvider>,
        );
    const bar = () => container.querySelector('[data-panel-progress]');
    try {
        await act(() => render(true));
        await act(() => void vi.advanceTimersByTime(PROGRESS_DELAY - 1));
        expect(bar()).toBeNull();
        await act(() => render(false));
        await act(() => void vi.advanceTimersByTime(PROGRESS_DELAY));
        expect(bar()).toBeNull();

        await act(() => {
            render(true);
            startContinuous();
            startContinuous();
        });
        await act(() => void vi.advanceTimersByTime(PROGRESS_DELAY));
        expect(bar()).not.toBeNull();
        await act(() => {
            render(false);
            setComplete();
        });
        expect(bar()).not.toBeNull();
        await act(() => void setComplete());
        expect(bar()).toBeNull();
    } finally {
        await act(() => root.unmount());
        vi.useRealTimers();
        vi.unstubAllGlobals();
    }
});
