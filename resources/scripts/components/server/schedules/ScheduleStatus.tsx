import { useTranslation } from 'react-i18next';
import { AnimatePresence, motion } from 'framer-motion';
import usePanelReducedMotion from '@/reviactyl/ui/usePanelReducedMotion';
import Spinner from '@/reviactyl/elements/Spinner';
import BackupCompletedCheck from '@/components/server/backups/BackupCompletedCheck';
import type { RunRequestState } from './RunScheduleButton';
import useScheduleAnimation from './useScheduleAnimation';

export default function ScheduleStatus({
    active,
    processing,
    requestState,
}: {
    active: boolean;
    processing: boolean;
    requestState: RunRequestState;
}) {
    const { t } = useTranslation('server/schedules');
    const phase = useScheduleAnimation(processing, requestState);
    const reduceMotion = usePanelReducedMotion();

    const status = requestState === 'unknown' ? requestState : phase;

    return (
        <span className='ml-4 flex shrink-0 items-center' role='status'>
            <AnimatePresence mode='wait' initial={false}>
                <motion.span
                    key={status}
                    className='flex items-center'
                    initial={reduceMotion ? false : { opacity: 0, scale: 0.8 }}
                    animate={{ opacity: 1, scale: 1 }}
                    exit={reduceMotion ? { opacity: 1, scale: 1 } : { opacity: 0, scale: 0.8 }}
                    transition={{ duration: reduceMotion ? 0 : 0.15 }}
                >
                    {status === 'unknown' || status === 'skipped' ? (
                        <span className='rounded-ui bg-gray-700 px-2 py-px text-xs uppercase text-gray-100'>
                            {t(status === 'unknown' ? 'status-unknown' : 'run-skipped')}
                        </span>
                    ) : phase === 'spinning' ? (
                        <span className='flex items-center rounded-full bg-gray-700 px-2 py-px text-xs uppercase text-gray-100'>
                            <span className='mr-2 flex h-3.5 w-3.5 shrink-0 items-center justify-center' aria-hidden>
                                <Spinner size='small' className='h-3.5! w-3.5! motion-reduce:animate-none' />
                            </span>
                            Processing
                        </span>
                    ) : phase === 'check' ? (
                        <>
                            <BackupCompletedCheck />
                            <span className='sr-only'>{t('run-finished')}</span>
                        </>
                    ) : (
                        <span
                            className={`rounded-ui px-2 py-px text-xs uppercase ${
                                active ? 'bg-success/20 text-success-text' : 'bg-danger/20 text-danger-text'
                            }`}
                        >
                            {active ? 'Active' : 'Inactive'}
                        </span>
                    )}
                </motion.span>
            </AnimatePresence>
        </span>
    );
}
