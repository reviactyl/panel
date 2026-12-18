import { ExtensionLayout } from '@/extensions/ExtensionLayout';
import { useEffect, useState } from 'react';
import { Suspense, lazy } from 'react';
import { useLocation, useRoutes } from 'react-router-dom';
import Navigate from '@/reviactyl/components/Navigate';
import DashboardContainer from '@/components/dashboard/DashboardContainer';
import { NotFound } from '@/reviactyl/elements/ScreenBlock';
import Spinner from '@/reviactyl/elements/Spinner';
import routes, { loadScreenNamespaces } from '@/routers/routes';
import { RouterContainer } from '@/reviactyl/ui/RouterContainer';
import { XIcon, MenuIcon, ExternalLinkIcon } from '@heroicons/react/solid';
import { ContentContainer } from '@/reviactyl/ui/ContentContainer';
import MobileBottomBar from '@/reviactyl/ui/MobileBottomBar';
import { Navbar, Sidebar } from '@/reviactyl/components/Layout';
import { useStoreState } from 'easy-peasy';
import Announcement from '@/reviactyl/ui/Announcement';
import MaintenanceAlert from '@/reviactyl/ui/MaintenanceAlert';
import Maintenance from '@/reviactyl/ui/Maintenance';
import { useTranslation } from 'react-i18next';
import { FaHouse } from 'react-icons/fa6';
import { DesignifySidebarButton } from '@/state/designify';
import useModernHeaders from '@/reviactyl/ui/useModernHeaders';
import { ExtensionSlot } from '@/extensions/ExtensionSlot';
import { useExtensionRoutes } from '@/extensions/useExtensionRoutes';
import { useExtensions } from '@/extensions/useExtensions';
import { resolveExtensionIcon } from '@/extensions/iconResolver';
const PasskeysContainer = lazy(() => import('@/components/dashboard/PasskeysContainer'));
import { useSubuserPreview } from '@/context/SubuserPreviewContext';
import { motion } from 'framer-motion';
import warmRoutes from '@/routers/warmRoutes';

interface Props {
    route: any;
}

const NavItem = ({ route }: Props) => {
    const { t } = useTranslation('routes');
    const to = (value: string) => {
        return `/account/${value.replace(/^\/+/, '')}`;
    };

    return (
        <Navigate
            id={route.name}
            to={to(route.path ?? route.route)}
            end={route.end}
            onPointerEnter={() => void route.component.preload?.().catch(() => undefined)}
            onFocus={() => void route.component.preload?.().catch(() => undefined)}
            onTouchStart={() => void route.component.preload?.().catch(() => undefined)}
        >
            <span className='flex items-center'>
                {route.icon && <route.icon className={`w-5 me-1`} />} {route.name ? t(route.name as string) : null}
            </span>
        </Navigate>
    );
};

const DashboardNavigation = () => {
    const { t } = useTranslation('routes');
    const customSidebarButtons = useStoreState((state) => state.designify.data?.sidebarButtons ?? []);
    const { data: extensionData } = useExtensions();
    const { session } = useSubuserPreview();

    const dashboardExtensionRoutes = (Array.isArray(extensionData) ? extensionData : []).flatMap((extension) =>
        (extension.frontend?.routes?.dashboardRouter ?? [])
            .filter((route) => typeof route?.path === 'string' && route.path.trim().length > 0)
            .map((route, index) => ({
                id: `${extension.id}-dashboard-${index}`,
                label:
                    typeof route?.label === 'string' && route.label.trim().length > 0
                        ? route.label
                        : `${extension.name} Route`,
                path: route.path,
                icon: resolveExtensionIcon(typeof route?.icon === 'string' ? route.icon : undefined),
            })),
    );
    const normalizedSidebarButtons = (Array.isArray(customSidebarButtons) ? customSidebarButtons : []).filter(
        (button): button is DesignifySidebarButton =>
            typeof button?.label === 'string' &&
            button.label.trim().length > 0 &&
            typeof button?.url === 'string' &&
            button.url.trim().length > 0,
    );

    return (
        <>
            <div>
                <div className='mt-2'>
                    <span className='label -mb-2'>{t('index.dashboard')}</span>
                    <Navigate id='index.dashboard' to='/' end className='mt-2'>
                        <span className='flex items-center'>
                            <FaHouse className='w-5 me-1' /> {t('index.dashboard')}
                        </span>
                    </Navigate>
                </div>

                {!session && (
                    <div className='mt-2'>
                        <span className='label'>{t('account.overview')}</span>
                        {routes.account
                            .filter((route) => !!route.name)
                            .map((route) => (
                                <NavItem key={route.name} route={route} />
                            ))}
                    </div>
                )}
            </div>

            {!session && normalizedSidebarButtons.length > 0 && (
                <div className='mt-2'>
                    <span className='label'>{t('sidebar.more')}</span>
                    {normalizedSidebarButtons.map((button, index) => (
                        <a
                            key={`${button.url}-${index}`}
                            href={button.url}
                            target={button.newTab === true ? '_blank' : undefined}
                            rel={button.newTab === true ? 'noopener noreferrer' : undefined}
                        >
                            <span className='flex items-center'>
                                <ExternalLinkIcon className='w-4 h-4 me-2' />
                                {button.label}
                            </span>
                        </a>
                    ))}
                </div>
            )}

            {!session && dashboardExtensionRoutes.length > 0 && (
                <div className='mt-2'>
                    <span className='label'>{t('sidebar.extensions')}</span>
                    {dashboardExtensionRoutes.map((route) => (
                        <Navigate
                            key={route.id}
                            id={`ext:${route.id}`}
                            to={route.path.startsWith('/') ? route.path : `/${route.path.replace(/^\/+/, '')}`}
                        >
                            <span className='flex items-center'>
                                {route.icon.component ? <route.icon.component className='w-4 h-4 me-2' /> : null}
                                {route.label}
                            </span>
                        </Navigate>
                    ))}
                </div>
            )}
        </>
    );
};

/**
 * Renders the dashboard layout and routes.
 *
 * Displays the maintenance screen when maintenance is active unless a root administrator is viewing the account normally. Restricts account, passkey, and extension navigation during subuser preview sessions.
 *
 * @returns The dashboard interface or maintenance screen.
 */
function DashboardRouter() {
    const modernHeaders = useModernHeaders();
    const [isSidebarOpen, setSidebarOpen] = useState(false);
    const layoutType = useStoreState((state) => state.designify.data!.layoutType);
    const isUnderMaintenance = useStoreState((state) => state.designify.data?.isUnderMaintenance);
    const accountRootAdmin = useStoreState((state) => state.user.data?.rootAdmin);
    const injectedRoutes = useExtensionRoutes('dashboardRouter');
    const { session } = useSubuserPreview();
    const location = useLocation();
    const rootAdmin = accountRootAdmin && !session;

    useEffect(() => {
        setSidebarOpen(false);
    }, [location]);

    useEffect(
        () =>
            warmRoutes([
                () => loadScreenNamespaces([...routes.server.control.slice(0, 2), ...routes.account]),
                () => import('@/routers/loadRouter').then((routers) => routers.loadServerRouter()),
                routes.server.control[0]?.component.preload,
                routes.server.control[1]?.component.preload,
                ...routes.account.map((route) => route.component.preload),
            ]),
        [],
    );

    return (
        <>
            {isUnderMaintenance && !rootAdmin ? (
                <Maintenance />
            ) : (
                <RouterContainer>
                    <Navbar>
                        <div className='lg:hidden'>
                            <button
                                onClick={() => setSidebarOpen(!isSidebarOpen)}
                                className='text-muted bg-gray-900 p-2 rounded-ui'
                            >
                                {isSidebarOpen ? <XIcon className='w-6 h-6' /> : <MenuIcon className='w-6 h-6' />}
                            </button>
                        </div>
                    </Navbar>
                    <ContentContainer className={modernHeaders ? 'pe-0! lg:ps-60.25! 2xl:ps-68!' : undefined}>
                        {isSidebarOpen && (
                            <div
                                onClick={() => setSidebarOpen(false)}
                                data-wallpaper-backdrop
                                className='fixed inset-0 z-30 bg-scrim/40 backdrop-blur-xs transition-all duration-300 ease-in-out lg:hidden'
                            />
                        )}
                        <motion.div
                            initial={{ opacity: 1 }}
                            animate={{ opacity: 1 }}
                            transition={{ duration: 0.15, ease: 'easeIn' }}
                        >
                            <ExtensionLayout
                                name='dashboard:sidebar'
                                disabled={!!session}
                                fallback={
                                    <Sidebar isOpen={isSidebarOpen}>
                                        <DashboardNavigation />
                                    </Sidebar>
                                }
                                componentProps={{
                                    isOpen: isSidebarOpen,
                                    onClose: () => setSidebarOpen(false),
                                    children: <DashboardNavigation />,
                                }}
                            />
                        </motion.div>
                        <div
                            data-panel-route-content={location.pathname === '/' ? 'dashboard' : ''}
                            data-panel-route-transition={location.state?.panelRouteTransition ? '' : undefined}
                            className={`w-full min-w-0 flex-1 overflow-y-auto ${layoutType === 'modern' ? 'pb-24 lg:pb-0' : ''}`}
                        >
                            <Suspense fallback={<Spinner centered />}>
                                {useRoutes(
                                    [
                                        {
                                            path: '',
                                            element: (
                                                <>
                                                    {!session && <ExtensionSlot name='dashboard:router:above' />}
                                                    <Announcement />
                                                    <MaintenanceAlert />
                                                    <DashboardContainer />
                                                    {!session && <ExtensionSlot name='dashboard:router:below' />}
                                                </>
                                            ),
                                        },
                                        ...(!session ? routes.account : []).map(({ route, component: Component }) => ({
                                            path: `/account/${route}`.replace('//', '/'),
                                            element: (
                                                <>
                                                    <Announcement placement='account' />
                                                    <Component />
                                                </>
                                            ),
                                        })),
                                        ...(!session
                                            ? [
                                                  {
                                                      path: '/passkey/*',
                                                      element: <PasskeysContainer />,
                                                  },
                                              ]
                                            : []),
                                        ...(!session ? injectedRoutes : []),
                                        { path: '*', element: <NotFound /> },
                                    ],
                                    location,
                                )}
                            </Suspense>
                        </div>
                    </ContentContainer>
                    {layoutType === 'modern' && (
                        <MobileBottomBar
                            sidebarOpen={isSidebarOpen}
                            onShowSidebar={() => setSidebarOpen((open) => !open)}
                        />
                    )}
                </RouterContainer>
            )}
        </>
    );
}

export default DashboardRouter;
