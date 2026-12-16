import { useStoreState } from 'easy-peasy';
import { useReducedMotion } from 'framer-motion';
import type { ApplicationStore } from '@/state';

export default function usePanelReducedMotion(): boolean {
    const prefersReducedMotion = useReducedMotion();
    const disableAnimations = useStoreState(
        (state: ApplicationStore) => state.designify.data?.disableAnimations === true,
    );

    return prefersReducedMotion === true || disableAnimations;
}
