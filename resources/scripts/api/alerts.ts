import useSWR, { mutate, SWRResponse } from 'swr';
import http, { FractalResponseList } from '@/api/http';
import { AxiosError } from 'axios';
import { getUserSWRKey, useUserSWRKey } from '@/plugins/useSWRKey';
import { useStoreState } from '@/state/hooks';

export type AlertPlacement = 'dashboard' | 'server' | 'account' | 'auth';

export interface AlertButton {
    label: string;
    url: string;
    style: 'primary' | 'secondary';
    newTab: boolean;
}

export interface PanelAlert {
    uuid: string;
    type: string;
    title: string | null;
    message: string;
    color: string | null;
    buttons: AlertButton[];
    dismissible: boolean;
    dismissOnAction: boolean;
    redisplayAfterDays: number | null;
    dismissalsResetAt: Date | null;
}

const rawDataToAlert = (data: any): PanelAlert => ({
    uuid: data.uuid,
    type: data.type,
    title: data.title ?? null,
    message: data.message,
    color: data.color ?? null,
    buttons: (data.buttons ?? []).map((button: any) => ({
        label: button.label,
        url: button.url,
        style: button.style === 'secondary' ? 'secondary' : 'primary',
        newTab: !!button.new_tab,
    })),
    dismissible: !!data.dismissible,
    dismissOnAction: !!data.dismiss_on_action,
    redisplayAfterDays: data.redisplay_after_days ?? null,
    dismissalsResetAt: data.dismissals_reset_at ? new Date(data.dismissals_reset_at) : null,
});

const alertKey = (placement: AlertPlacement, server?: string) => ['alerts', placement, server ?? null];

const getAlerts = async (placement: AlertPlacement, server?: string, signal?: AbortSignal): Promise<PanelAlert[]> => {
    const { data } =
        placement === 'auth'
            ? await http.get('/auth/alerts')
            : await http.get('/api/client/alerts', { params: { placement, server }, ...(signal && { signal }) });

    return (data as FractalResponseList).data.map((datum) => rawDataToAlert(datum.attributes));
};

const useAlerts = (placement: AlertPlacement, server?: string): SWRResponse<PanelAlert[], AxiosError> => {
    const key = useUserSWRKey(alertKey(placement, server));
    const signedIn = useStoreState((state) => !!state.user.data?.uuid);
    const ready = placement === 'auth' ? !signedIn : placement !== 'server' || !!server;

    return useSWR(ready ? key : null, () => getAlerts(placement, server), {
        refreshInterval: 5 * 60 * 1000,
        revalidateIfStale: placement !== 'account' && placement !== 'server',
        shouldRetryOnError: false,
    });
};

export async function prepareAlerts(
    uuid: string,
    placement: 'account' | 'server',
    signal: AbortSignal,
    server?: string,
) {
    await mutate(
        getUserSWRKey(alertKey(placement, server), uuid),
        async () => {
            const alerts = await getAlerts(placement, server, signal);
            signal.throwIfAborted();
            return alerts;
        },
        { revalidate: false },
    );
}

const dismissAlert = async (uuid: string, placement: AlertPlacement, server?: string): Promise<void> => {
    await http.post(`/api/client/alerts/${uuid}/dismiss`, { placement, server });
};

const trackAlertClick = async (uuid: string, placement: AlertPlacement, server?: string): Promise<void> => {
    await http.post(
        `/api/client/alerts/${uuid}/click`,
        { placement, server },
        { adapter: 'fetch', fetchOptions: { keepalive: true } },
    );
};

export { useAlerts, getAlerts, dismissAlert, trackAlertClick };
