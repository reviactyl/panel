import { mutate } from 'swr';
import { getHttpSessionSignal } from '@/api/http';
import getLanguageList, { type LanguageInfo } from '@/api/getLanguageList';
import getNotificationSettings, { notificationSettingsEndpoint } from '@/api/account/getNotificationSettings';
import getSocialLogins, { type SocialLogin } from '@/api/account/getSocialLogins';
import { prepareAlerts } from '@/api/alerts';
import { store } from '@/state';

export interface AccountOverviewData {
    languages?: Record<string, LanguageInfo>;
    socialLogins?: SocialLogin[];
    notificationsPreloaded: boolean;
}

export async function prepareAccountOverview(signal: AbortSignal): Promise<AccountOverviewData> {
    const session = getHttpSessionSignal();
    const loading = AbortSignal.any([signal, session, AbortSignal.timeout(1500)]);
    const uuid = store.getState().user.data?.uuid;
    const providersEnabled = Object.values(window.SocialLoginConfiguration ?? {}).some(Boolean);
    const languageDeadline = new Promise<undefined>((resolve) => {
        if (loading.aborted) resolve(undefined);
        else loading.addEventListener('abort', () => resolve(undefined), { once: true });
    });
    const [languages, socialLogins, notificationsPreloaded] = await Promise.all([
        Promise.race([getLanguageList(), languageDeadline]),
        providersEnabled ? getSocialLogins(loading).catch(() => undefined) : undefined,
        getNotificationSettings(loading).then(
            async (settings) => {
                if (loading.aborted) return false;
                await mutate(notificationSettingsEndpoint, settings, { revalidate: false });
                return true;
            },
            () => false,
        ),
        uuid ? prepareAlerts(uuid, 'account', loading).catch(() => undefined) : undefined,
    ]);

    return { languages, socialLogins, notificationsPreloaded };
}
