import { lazy, memo, Suspense } from 'react';
import { ServerContext } from '@/state/server';
import ServerContentBlock from '@/reviactyl/elements/ServerContentBlock';
import isEqual from 'react-fast-compare';
import Spinner from '@/reviactyl/elements/Spinner';
import Features from '@feature/Features';
import ConsoleBlock from '@/components/server/console/ConsoleBlock';
import { Alert } from '@/reviactyl/elements/alert';
import { useTranslation } from 'react-i18next';
import { ExtensionSlot } from '@/extensions/ExtensionSlot';
import ServerDetailsBlock from './ServerDetailsBlock';
import useStatsHistory from './useStatsHistory';
import ChartBlock from './ChartBlock';

const StatGraphs = lazy(() => import('@/components/server/console/StatGraphs'));

export type PowerAction = 'start' | 'stop' | 'restart' | 'kill';

const ServerConsoleContainer = () => {
    const { t } = useTranslation('server/console');
    const isInstalling = ServerContext.useStoreState((state) => state.server.isInstalling);
    const isTransferring = ServerContext.useStoreState((state) => state.server.data!.isTransferring);
    const eggFeatures = ServerContext.useStoreState((state) => state.server.data!.eggFeatures, isEqual);
    const isNodeUnderMaintenance = ServerContext.useStoreState((state) => state.server.data!.isNodeUnderMaintenance);
    const eggId = ServerContext.useStoreState((state) => state.server.data!.eggId);
    const nestId = ServerContext.useStoreState((state) => state.server.data!.nestId);
    const statsHistory = useStatsHistory();

    return (
        <ServerContentBlock title={t('title')} animate={false}>
            {(isNodeUnderMaintenance || isInstalling || isTransferring) && (
                <Alert type={'warning'} className={'mb-4'}>
                    {isNodeUnderMaintenance
                        ? t('node-under-maintenance')
                        : isInstalling
                          ? t('server-installing')
                          : t('server-transferring')}
                </Alert>
            )}
            <ExtensionSlot name='server:console:above' context={{ eggId, nestId }} />
            <div className={'grid grid-cols-4 gap-2 sm:gap-4 mb-4'}>
                <div className={'flex w-full min-w-0 col-span-4 lg:col-span-3'}>
                    <Spinner.Suspense>
                        <ConsoleBlock />
                    </Spinner.Suspense>
                </div>
                <ServerDetailsBlock className={'col-span-4 lg:col-span-1 order-last lg:order-0'} />
            </div>
            <div className={'grid grid-cols-1 md:grid-cols-3 gap-2 sm:gap-4 mt-2'}>
                <Suspense
                    fallback={['cpu-load', 'memory', 'network'].map((chart) => (
                        <ChartBlock key={chart} title={t(chart)}>
                            <div className='aspect-2/1' />
                        </ChartBlock>
                    ))}
                >
                    <StatGraphs history={statsHistory} />
                </Suspense>
            </div>
            <ExtensionSlot name='server:console:below' context={{ eggId, nestId }} />
            <Features enabled={eggFeatures} />
        </ServerContentBlock>
    );
};

export default memo(ServerConsoleContainer, isEqual);
