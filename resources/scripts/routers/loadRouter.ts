import preloadable from '@/plugins/preloadable';
import i18n from '@/i18n';
import type { ComponentType } from 'react';
import { matchRoutes } from 'react-router-dom';
import { prepareServer } from '@/api/server/getServer';
import { requestPageData } from './pageData';
import { getPreviewToken } from '@/lib/subuserPreviewStorage';
import type { AccountOverviewData } from './accountOverview';
import { trackPageData } from '@/api/prefetch';
import { prepareAlerts } from '@/api/alerts';
import { getHttpSessionSignal } from '@/api/http';
import type { ServerEntry } from '@/state/server';

export interface PanelRouteData {
    accountOverview?: AccountOverviewData;
    serverEntry?: ServerEntry;
}

const router = (load: () => Promise<{ default: ComponentType }>, namespaces: string[]) =>
    preloadable(() => Promise.all([load(), i18n.loadNamespaces(namespaces)]).then(([module]) => module));

export const DashboardRouter = router(
    () => import('./DashboardRouter'),
    ['dashboard/account', 'dashboard/index', 'routes', 'notifications', 'server/users'],
);
export const ServerRouter = router(
    () => import('./ServerRouter'),
    ['dashboard/account', 'server/index', 'server/console', 'routes', 'notifications', 'server/users'],
);
export const AuthenticationRouter = router(
    () => import('./AuthenticationRouter'),
    ['auth', 'dashboard/account', 'server/users'],
);
export const PublicServerStatus = preloadable(() => import('@/components/public/PublicServerStatus'));
export const loadDashboardRouter = DashboardRouter.preload;
export const loadServerRouter = ServerRouter.preload;
export const loadAuthenticationRouter = AuthenticationRouter.preload;

export const preloadAppRoute = (pathname: string) => {
    if (pathname.startsWith('/server/')) return loadServerRouter();
    if (pathname.startsWith('/auth/')) return loadAuthenticationRouter();
    if (pathname.startsWith('/status/')) return PublicServerStatus.preload();
    return loadDashboardRouter();
};

async function loadScreenForPath(server: RegExpMatchArray | null, account: RegExpMatchArray | null) {
    const { default: routes } = await import('./routes');
    const definitions = server ? Object.values(routes.server).flat() : routes.account;
    const matches = matchRoutes(
        definitions.map(({ route, component }) => ({ path: route, handle: component })),
        server?.[2] || `/${account?.[1] ?? ''}`,
    );
    await matches?.at(-1)?.route.handle.preload?.();
}

async function prepareServerPage(id: string, url: URL, previousPath: string, user: string, signal: AbortSignal) {
    const path = url.pathname.replace(/^\/server\/[^/]+/, '').replace(/\/$/, '');
    if (previousPath.split('/')[2] !== id || !previousPath.startsWith('/server/')) {
        const session = getHttpSessionSignal();
        const batch = requestPageData(url.pathname, url.search);
        let responses: Record<string, string> | undefined;
        if (batch) {
            trackPageData(batch);
            void batch.then((data) => (responses = data)).catch(() => undefined);
        }
        const [server, permissions] = await prepareServer(id);
        const loading = AbortSignal.any([signal, session, AbortSignal.timeout(800)]);
        if (batch && !loading.aborted) {
            await prepareAlerts(user, 'server', loading, server.uuid).catch(() => undefined);
        }
        if (!signal.aborted && !session.aborted) {
            const websocket = !path && responses?.[`/api/client/servers/${server.uuid}/websocket`];
            const preview = websocket ? JSON.parse(websocket)?.data?.console_preview : undefined;
            const consolePreview =
                Array.isArray(preview) && preview.every((line) => typeof line === 'string') ? preview : undefined;
            return { id, server, permissions, consolePreview };
        }
    } else if (path === '/files' && (!url.hash || url.hash === '#/')) {
        const { waitForPreparedRootDirectory } = await import('@/plugins/useFileManagerSwr');
        await waitForPreparedRootDirectory(id);
    }

    return undefined;
}

export async function prepareNavigation(
    url: URL,
    previousPath: string,
    user: string | undefined,
    signal: AbortSignal,
): Promise<PanelRouteData | null> {
    const path = url.pathname;
    if (path.startsWith('/auth/') || !user) return null;

    const shell = preloadAppRoute(path);
    const server = path.match(/^\/server\/([^/]+)(\/.*)?$/);
    const account = path.match(/^\/account(?:\/(.*))?$/);
    const screen = server || account ? loadScreenForPath(server, account) : undefined;
    const info = server?.[1] ? prepareServerPage(server[1], url, previousPath, user, signal) : undefined;
    const dashboard = path === '/' ? requestPageData(path, url.search) : undefined;
    if (dashboard) trackPageData(dashboard);
    const overview =
        account && !account[1] && !getPreviewToken()
            ? import('./accountOverview').then(({ prepareAccountOverview }) => prepareAccountOverview(signal))
            : undefined;

    const [prepared, entry] = await Promise.allSettled([overview, info, shell, screen, dashboard]);
    return {
        accountOverview: prepared.status === 'fulfilled' ? prepared.value : undefined,
        serverEntry: entry.status === 'fulfilled' ? entry.value : undefined,
    };
}
