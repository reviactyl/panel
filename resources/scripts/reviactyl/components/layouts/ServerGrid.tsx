import { prepareServerPage } from '@/routers/pageData';
import preloadServerConsole from '@/routers/preloadServerConsole';
import React, { useState } from 'react';
import { FaFloppyDisk, FaGlobe, FaMemory, FaMicrochip, FaTriangleExclamation } from 'react-icons/fa6';
import { Link } from 'react-router-dom';
import { prepareServer, type Server } from '@/api/server/getServer';
import useServerResources from '@/plugins/useServerResources';
import { bytesToString, ip, mbToBytes } from '@/lib/formatters';
import Spinner from '@/reviactyl/elements/Spinner';
import Card from '@/reviactyl/ui/Card';
import Title from '@/reviactyl/ui/Title';
import { StatBlock } from '@/reviactyl/ui/StatBlock';
import { useTranslation } from 'react-i18next';
import Blur from '@/reviactyl/ui/Blur';
import { useStoreState } from '@/state/hooks';

// Determines if the current value is in an alarm threshold so we can show it in red rather
// than the more faded default style.
const isAlarmState = (current: number, limit: number): boolean => limit > 0 && current / mbToBytes(limit) >= 0.9;

import ChangeCategoryModal from '@/components/dashboard/ChangeCategoryModal';

export default ({
    server,
    className,
    onCategoryChanged,
    onMove,
    showCategory = true,
}: {
    server: Server;
    className?: string;
    onCategoryChanged?: () => void;
    onMove?: () => void;
    showCategory?: boolean;
}) => {
    const { t } = useTranslation('dashboard/index');
    const backgroundIcon = useStoreState((state) => state.designify.data?.cardIconStyle === 'background');
    const enlargedIcon = useStoreState((state) => state.designify.data?.cardIconSize === 'enlarged');
    const { ref, stats, isSuspended } = useServerResources(server);
    const [isCategoryModalVisible, setCategoryModalVisible] = useState(false);

    const alarms = { cpu: false, memory: false, disk: false };
    if (stats) {
        alarms.cpu = server.limits.cpu === 0 ? false : stats.cpuUsagePercent >= server.limits.cpu * 0.9;
        alarms.memory = isAlarmState(stats.memoryUsageInBytes, server.limits.memory);
        alarms.disk = server.limits.disk === 0 ? false : isAlarmState(stats.diskUsageInBytes, server.limits.disk);
    }

    const diskLimit = server.limits.disk !== 0 ? bytesToString(mbToBytes(server.limits.disk)) : t('server.unlimited');
    const memoryLimit =
        server.limits.memory !== 0 ? bytesToString(mbToBytes(server.limits.memory)) : t('server.unlimited');
    const cpuLimit = server.limits.cpu !== 0 ? server.limits.cpu + ' %' : t('server.unlimited');

    const statusLabel =
        stats &&
        {
            offline: t('server.offline'),
            running: t('server.online'),
            starting: t('server.starting'),
            stopping: t('server.stopping'),
        }[stats.status];

    // Check if server is in a other state (suspended, transferring, etc.)
    const isSpecialState =
        isSuspended || server.isNodeUnderMaintenance || server.isTransferring || (server.status && !stats);

    return (
        <React.Fragment>
            {showCategory && (
                <ChangeCategoryModal
                    server={server}
                    visible={isCategoryModalVisible}
                    onDismissed={() => {
                        setCategoryModalVisible(false);
                        onCategoryChanged?.();
                    }}
                />
            )}
            <Link
                onClick={(event) => {
                    if (
                        !event.defaultPrevented &&
                        event.button === 0 &&
                        !event.metaKey &&
                        !event.ctrlKey &&
                        !event.shiftKey &&
                        !event.altKey
                    ) {
                        prepareServer(server.id);
                    }
                }}
                onMouseDown={prepareServerPage}
                onPointerEnter={preloadServerConsole}
                onFocus={preloadServerConsole}
                onTouchStart={preloadServerConsole}
                ref={ref}
                to={`/server/${server.id}/`}
                className={className}
            >
                <Card className='p-6! relative isolate overflow-hidden'>
                    <img
                        src={server.eggImage || '/reviactyl/icon.png'}
                        alt=''
                        className={`absolute -z-10 pointer-events-none select-none object-contain ${
                            backgroundIcon
                                ? `inset-0 h-full w-full opacity-30 ${enlargedIcon ? 'scale-150' : ''}`
                                : 'end-4 top-1/2 -translate-y-1/2 h-40 w-40 max-w-[50%] opacity-40'
                        }`}
                    />
                    <div className='flex items-center justify-between pb-5 gap-x-2'>
                        <div className='flex-1 min-w-0'>
                            <Title className='block max-w-[10ch] truncate text-2xl sm:max-w-none' title={server.name}>
                                {server.name}
                            </Title>
                            {(showCategory || onMove) && (
                                <div
                                    role='button'
                                    tabIndex={0}
                                    aria-label={onMove ? `${t('folders.move-server')}: ${server.name}` : undefined}
                                    onKeyDown={(event) => {
                                        if (event.key === 'Enter' || event.key === ' ') {
                                            event.preventDefault();
                                            event.stopPropagation();
                                            if (onMove) onMove();
                                            else setCategoryModalVisible(true);
                                        }
                                    }}
                                    onClick={(e) => {
                                        e.preventDefault();
                                        e.stopPropagation();
                                        if (onMove) onMove();
                                        else setCategoryModalVisible(true);
                                    }}
                                    className={
                                        'inline-block text-[10px] px-2 py-0.5 rounded-full mt-1 border transition hover:brightness-110 cursor-pointer'
                                    }
                                    style={
                                        server.category
                                            ? {
                                                  backgroundColor: `color-mix(in srgb, ${server.category.color || '#3b82f6'} 20%, transparent)`,
                                                  borderColor: `color-mix(in srgb, ${server.category.color || '#3b82f6'} 25%, transparent)`,
                                                  color: `color-mix(in srgb, ${server.category.color || '#3b82f6'} 25%, rgb(var(--color-100)))`,
                                              }
                                            : {
                                                  backgroundColor: 'var(--color-gray-800)',
                                                  borderColor: 'var(--color-gray-700)',
                                                  color: 'var(--color-gray-400)',
                                              }
                                    }
                                >
                                    {server.category
                                        ? server.category.name
                                        : t(onMove ? 'folders.home' : 'categories.set-category')}
                                </div>
                            )}
                        </div>
                        {statusLabel && (
                            <span
                                className={`py-1 px-3 text-xs font-medium rounded-ui
                                ${
                                    stats?.status === 'offline'
                                        ? 'bg-danger/20 text-danger-text border border-danger/30'
                                        : stats?.status === 'running'
                                          ? 'bg-success/20 text-success-text border border-success/30'
                                          : stats?.status === 'starting'
                                            ? 'bg-amber-500/20 text-amber-700 dark:text-amber-400 border border-amber-500/30'
                                            : stats?.status === 'stopping'
                                              ? 'bg-orange-500/20 text-orange-700 dark:text-orange-400 border border-orange-500/30'
                                              : ''
                                }
                            `}
                            >
                                {statusLabel}
                            </span>
                        )}
                    </div>
                    <div
                        className={`${
                            isSpecialState
                                ? 'flex justify-center items-center min-h-25'
                                : 'grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-4'
                        } mt-4`}
                    >
                        {!stats || isSuspended || server.isNodeUnderMaintenance ? (
                            isSuspended ? (
                                <React.Fragment>
                                    <StatBlock className='bg-danger/20 backdrop-blur-xs border border-danger/80'>
                                        <p className='text-danger-text font-medium'>
                                            {server.status === 'suspended'
                                                ? t('server.suspended')
                                                : t('server.connection-error')}
                                        </p>
                                    </StatBlock>
                                </React.Fragment>
                            ) : server.isNodeUnderMaintenance ? (
                                <React.Fragment>
                                    <StatBlock className='backdrop-blur-xs bg-yellow-500/50 border border-yellow-500/70'>
                                        <span className='w-4 sm:w-5 text-yellow-700 dark:text-yellow-400'>
                                            <FaTriangleExclamation />
                                        </span>
                                        <p className='text-yellow-700 dark:text-yellow-400 font-medium'>
                                            {' '}
                                            {t('server.maintenance')}
                                        </p>
                                    </StatBlock>
                                </React.Fragment>
                            ) : server.isTransferring || server.status ? (
                                <React.Fragment>
                                    <StatBlock className='backdrop-blur-xs bg-yellow-500/50 border border-yellow-500/70'>
                                        <span className='w-4 sm:w-5 text-yellow-700 dark:text-yellow-400'>
                                            <FaTriangleExclamation />
                                        </span>
                                        <p className='text-yellow-700 dark:text-yellow-400 font-medium'>
                                            {' '}
                                            {server.isTransferring
                                                ? t('server.transferring')
                                                : server.status === 'installing'
                                                  ? t('server.installing')
                                                  : server.status === 'restoring_backup'
                                                    ? t('server.restoring-backup')
                                                    : t('server.unavailable')}
                                        </p>
                                    </StatBlock>
                                </React.Fragment>
                            ) : (
                                <Spinner size={'small'} />
                            )
                        ) : (
                            <React.Fragment>
                                <StatBlock
                                    dir='ltr'
                                    className='backdrop-blur-xs bg-gray-600/20 border border-gray-600/50'
                                >
                                    <span className='w-4 sm:w-5 text-gray-300'>
                                        <FaGlobe />
                                    </span>
                                    <Blur className={`text-xs sm:text-sm text-gray-100`}>
                                        {server.allocations
                                            .filter((alloc) => alloc.isDefault)
                                            .map((allocation) => (
                                                <React.Fragment key={allocation.ip + allocation.port.toString()}>
                                                    {allocation.alias || ip(allocation.ip)}:{allocation.port}
                                                </React.Fragment>
                                            ))}
                                    </Blur>
                                </StatBlock>
                                <StatBlock
                                    dir='ltr'
                                    className='backdrop-blur-xs bg-gray-600/20 border border-gray-600/50'
                                >
                                    <span className='w-4 sm:w-5 text-gray-300'>
                                        <FaMicrochip />
                                    </span>
                                    <p className={alarms.cpu ? 'text-danger-text' : ''}>
                                        {stats.cpuUsagePercent.toFixed(2)}%
                                    </p>
                                    <span className='text-xs sm:text-sm text-gray-300'>/ {cpuLimit}</span>
                                </StatBlock>
                                <StatBlock
                                    dir='ltr'
                                    className='backdrop-blur-xs bg-gray-600/20 border border-gray-600/50'
                                >
                                    <span className='w-4 sm:w-5 text-gray-300'>
                                        <FaMemory />
                                    </span>
                                    <p className={alarms.memory ? 'text-danger-text' : ''}>
                                        {bytesToString(stats.memoryUsageInBytes)}
                                    </p>
                                    <span className='text-xs sm:text-sm text-gray-300'>/ {memoryLimit}</span>
                                </StatBlock>
                                <StatBlock
                                    dir='ltr'
                                    className='backdrop-blur-xs bg-gray-600/20 border border-gray-600/50'
                                >
                                    <span className='w-4 sm:w-5 text-gray-300'>
                                        <FaFloppyDisk />
                                    </span>
                                    <p className={alarms.disk ? 'text-danger-text' : ''}>
                                        {bytesToString(stats.diskUsageInBytes)}
                                    </p>
                                    <span className='text-xs sm:text-sm text-gray-300'>/ {diskLimit}</span>
                                </StatBlock>
                            </React.Fragment>
                        )}
                    </div>
                </Card>
            </Link>
        </React.Fragment>
    );
};
