import useTheme from '@/plugins/useTheme';
import { useState } from 'react';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend,
} from 'chart.js';
import { Line } from 'react-chartjs-2';
import { ServerContext } from '@/state/server';
import useSWR from 'swr';
import Spinner from '@/reviactyl/elements/Spinner';
import ServerContentBlock from '@/reviactyl/elements/ServerContentBlock';
import { format } from 'date-fns';
import http from '@/api/http';
import FlashMessageRender from '@/components/FlashMessageRender';
import MessageBox from '@/components/MessageBox';
import { bytesToMb, megabyteLabel } from '@/lib/formatters';
import { useTranslation } from 'react-i18next';
import Select from '@/reviactyl/elements/Select';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend);

interface StatPoint {
    timestamp: string;
    cpu_absolute: number;
    memory_bytes: number;
    disk_bytes: number;
    network_rx_bytes: number;
    network_tx_bytes: number;
}

interface StatsResponse {
    data: StatPoint[];
}

type TimeRange = '1' | '3' | '7';

export default () => {
    useTheme();
    const colors = getComputedStyle(document.documentElement);
    const textColor = `rgb(${colors.getPropertyValue('--text-muted').trim()})`;
    const gridColor = `rgb(${colors.getPropertyValue('--color-700').trim()} / 0.5)`;
    const primaryColor = colors.getPropertyValue('--text-primary').trim();
    const successColor = colors.getPropertyValue('--text-success').trim();
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const [days, setDays] = useState<TimeRange>('1');
    const { t } = useTranslation('server/metrics');

    const { data, error, isValidating } = useSWR<StatsResponse>(
        [uuid, '/resources/history', days],
        async ([uuid, url, days]) => {
            const { data } = await http.get(`/api/client/servers/${uuid}${url}`, {
                params: { days: Number(days) },
            });
            return data;
        },
        { refreshInterval: 60_000 },
    );

    const stats = data?.data || [];

    // Dynamic time format based on selected range
    const timeFormat = days === '1' ? 'HH:mm' : 'MM/dd HH:mm';

    const chartOptions = {
        responsive: true,
        plugins: {
            legend: {
                position: 'top' as const,
                labels: {
                    color: textColor,
                },
            },
            title: {
                display: false,
            },
        },
        scales: {
            y: {
                grid: {
                    color: gridColor,
                },
                ticks: {
                    color: textColor,
                },
            },
            x: {
                grid: {
                    display: false,
                },
                ticks: {
                    color: textColor,
                    maxTicksLimit: 10,
                },
            },
        },
    };

    const cpuData = {
        labels: stats.map((s) => format(new Date(s.timestamp), timeFormat)),
        datasets: [
            {
                label: t('charts.cpu.label'),
                data: stats.map((s) => s.cpu_absolute),
                borderColor: `rgb(${primaryColor})`,
                backgroundColor: `rgb(${primaryColor} / 0.15)`,
                tension: 0.2,
            },
        ],
    };

    const memoryData = {
        labels: stats.map((s) => format(new Date(s.timestamp), timeFormat)),
        datasets: [
            {
                label: t('charts.memory.label', { unit: megabyteLabel() }),
                data: stats.map((s) => Number(bytesToMb(s.memory_bytes).toFixed(2))),
                borderColor: `rgb(${successColor})`,
                backgroundColor: `rgb(${successColor} / 0.15)`,
                tension: 0.2,
            },
        ],
    };

    const diskData = {
        labels: stats.map((s) => format(new Date(s.timestamp), timeFormat)),
        datasets: [
            {
                label: t('charts.disk.label', { unit: megabyteLabel() }),
                data: stats.map((s) => Number(bytesToMb(s.disk_bytes).toFixed(2))),
                borderColor: 'rgb(245, 158, 11)',
                backgroundColor: 'rgba(245, 158, 11, 0.5)',
                tension: 0.2,
            },
        ],
    };

    const networkData = {
        labels: stats.map((s) => format(new Date(s.timestamp), timeFormat)),
        datasets: [
            {
                label: t('charts.network.rx_label', { unit: megabyteLabel() }),
                data: stats.map((s) => Number(bytesToMb(s.network_rx_bytes).toFixed(2))),
                borderColor: 'rgb(139, 92, 246)',
                backgroundColor: 'rgba(139, 92, 246, 0.5)',
                tension: 0.2,
            },
            {
                label: t('charts.network.tx_label', { unit: megabyteLabel() }),
                data: stats.map((s) => Number(bytesToMb(s.network_tx_bytes).toFixed(2))),
                borderColor: 'rgb(236, 72, 153)',
                backgroundColor: 'rgba(236, 72, 153, 0.5)',
                tension: 0.2,
            },
        ],
    };

    return (
        <ServerContentBlock title={t('title')}>
            <FlashMessageRender byKey={'server:metrics'} />
            <div className='mb-4 flex justify-end space-x-2'>
                <Select value={days} onChange={(e) => setDays(e.target.value as TimeRange)} className={'w-auto!'}>
                    <option value={1}>{t('time_range.last_24_hours')}</option>
                    <option value={3}>{t('time_range.last_3_days')}</option>
                    <option value={7}>{t('time_range.last_7_days')}</option>
                </Select>
            </div>

            {error ? (
                <MessageBox type='error'>{t('error')}</MessageBox>
            ) : !data && isValidating ? (
                <Spinner centered />
            ) : (
                <div className='grid grid-cols-1 gap-4 md:grid-cols-2'>
                    <div className='rounded-ui border border-gray-800 bg-gray-900 p-4'>
                        <h3 className='mb-2 font-semibold text-gray-200'>{t('charts.cpu.title')}</h3>
                        <div className='h-64'>
                            <Line options={{ ...chartOptions, maintainAspectRatio: false }} data={cpuData} />
                        </div>
                    </div>
                    <div className='rounded-ui border border-gray-800 bg-gray-900 p-4'>
                        <h3 className='mb-2 font-semibold text-gray-200'>{t('charts.memory.title')}</h3>
                        <div className='h-64'>
                            <Line options={{ ...chartOptions, maintainAspectRatio: false }} data={memoryData} />
                        </div>
                    </div>
                    <div className='rounded-ui border border-gray-800 bg-gray-900 p-4'>
                        <h3 className='mb-2 font-semibold text-gray-200'>{t('charts.disk.title')}</h3>
                        <div className='h-64'>
                            <Line options={{ ...chartOptions, maintainAspectRatio: false }} data={diskData} />
                        </div>
                    </div>
                    <div className='rounded-ui border border-gray-800 bg-gray-900 p-4'>
                        <h3 className='mb-2 font-semibold text-gray-200'>{t('charts.network.title')}</h3>
                        <div className='h-64'>
                            <Line options={{ ...chartOptions, maintainAspectRatio: false }} data={networkData} />
                        </div>
                    </div>
                </div>
            )}
        </ServerContentBlock>
    );
};
