import { useEffect, useState } from 'react';
import { useStoreState } from 'easy-peasy';
import type { ApplicationStore } from '@/state';

export const PROGRESS_DELAY = 350;

export default function ProgressBar({ navigating }: { navigating: boolean }) {
    const pending = useStoreState((state: ApplicationStore) => state.progress.pending > 0);
    const busy = pending || navigating;
    const [visible, setVisible] = useState(false);

    useEffect(() => {
        if (!busy) {
            setVisible(false);
            return;
        }

        const timer = setTimeout(() => setVisible(true), PROGRESS_DELAY);
        return () => clearTimeout(timer);
    }, [busy]);

    if (!busy || !visible) return null;

    return (
        <div data-panel-progress aria-hidden='true' className='pointer-events-none fixed inset-x-0 top-0 z-60 h-0.5'>
            <div className='panel-progress-fill h-full bg-reviactyl' />
        </div>
    );
}
