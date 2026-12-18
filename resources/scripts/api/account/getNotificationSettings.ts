import http from '@/api/http';

export interface NotificationCategory {
    category: string;
    database: boolean;
    email: boolean;
    emailAvailable: boolean;
}

export interface NotificationSettings {
    categories: NotificationCategory[];
}

export const notificationSettingsEndpoint = '/api/client/account/notifications';

export default async function getNotificationSettings(signal?: AbortSignal): Promise<NotificationSettings> {
    return (await http.get(notificationSettingsEndpoint, signal ? { signal } : undefined)).data;
}
