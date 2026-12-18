import { action, Action } from 'easy-peasy';

export interface ProgressStore {
    pending: number;

    startContinuous: Action<ProgressStore>;
    setComplete: Action<ProgressStore>;
}

const progress: ProgressStore = {
    pending: 0,

    startContinuous: action((state) => {
        state.pending++;
    }),

    setComplete: action((state) => {
        state.pending = Math.max(0, state.pending - 1);
    }),
};

export default progress;
