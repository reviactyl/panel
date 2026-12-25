import { useEffect, type ReactNode } from 'react';
import {
    DashboardRouter,
    ServerRouter,
    AuthenticationRouter,
    PublicServerStatus,
    preloadAppRoute,
    prepareNavigation,
    type PanelRouteData,
} from '@/routers/loadRouter';
import type { PanelUser } from '@/state/user';
import { rawUserToUserData } from '@/lib/user';
import {
    createBrowserRouter,
    RouterProvider,
    Route,
    Routes,
    useLoaderData,
    useMatch,
    useNavigation,
} from 'react-router-dom';
import { StoreProvider, useStoreState } from 'easy-peasy';
import { store, type ApplicationStore } from '@/state';
import { MotionConfig } from 'framer-motion';
import { SiteSettings } from '@/state/settings';
import { DesignifySettings } from '@/state/designify';
import ProgressBar from '@/reviactyl/elements/ProgressBar';
import { NotFound } from '@/reviactyl/elements/ScreenBlock';
import AuthenticatedRoute from '@/reviactyl/elements/AuthenticatedRoute';
import { ServerContext } from '@/state/server';
import { registerRouter } from '@/routers/navigation';
import watchPageData from '@/routers/pageData';
import '@/assets/tailwind.css';
import Spinner from '@/reviactyl/elements/Spinner';
import { Theme } from '@/reviactyl/ui/Theme';
import { LocaleLoader } from '@/reviactyl/ui/LanguageSwitcher';
import { SubuserPreviewProvider } from '@/context/SubuserPreviewContext';
import { SubuserPreviewFrame } from '@/components/subuser-preview/SubuserPreviewFrame';

if (import.meta.env.PROD) void preloadAppRoute(window.location.pathname).catch(() => undefined);

interface ExtendedWindow extends Window {
    SiteConfiguration?: SiteSettings;
    PanelConfiguration?: DesignifySettings;
    PanelUser?: PanelUser;
}

const previewColorKeys = ['colorPrimary', 'colorSuccess', 'colorDanger', 'colorSecondary'] as const;

const previewPaletteSteps = ['50', '100', '200', '300', '400', '500', '600', '700', '800', '900', '950'] as const;

const toRgbChannels = (hex: string): string | null => {
    const match = hex.match(/^#([\da-f]{3}|[\da-f]{6})$/i);
    if (!match) return null;

    const matchedHex = match[1];
    if (!matchedHex) return null;

    const value = matchedHex.length === 3 ? matchedHex.replace(/(.)/g, '$1$1') : matchedHex;
    const number = Number.parseInt(value, 16);

    return `${(number >> 16) & 255} ${(number >> 8) & 255} ${number & 255}`;
};

const DesignifyMotionProvider = ({ children }: { children: ReactNode }) => {
    const disableAnimations = useStoreState(
        (state: ApplicationStore) => state.designify.data?.disableAnimations === true,
    );

    return <MotionConfig reducedMotion={disableAnimations ? 'always' : 'user'}>{children}</MotionConfig>;
};

const DesignifyPreviewBridge = () => {
    useEffect(() => {
        if (window.self === window.top) return;
        const savedFontUrl = document.querySelector<HTMLLinkElement>('link[data-designify-font]')?.href;
        const savedHeadingFontUrl = document.querySelector<HTMLLinkElement>('link[data-designify-heading-font]')?.href;

        const handlePreviewUpdate = (event: MessageEvent) => {
            if (event.origin !== window.location.origin || event.source !== window.parent) return;
            if (event.data?.type !== 'reviactyl:designify-preview' || !event.data.settings) return;

            const settings = event.data.settings as DesignifySettings & Record<string, unknown>;
            const existingSettings = (window.PanelConfiguration ?? {}) as DesignifySettings & Record<string, unknown>;
            const nextSettings = { ...existingSettings, ...settings } as DesignifySettings & Record<string, unknown>;

            window.PanelConfiguration = nextSettings;
            store.getActions().designify.setDesignify(nextSettings);

            const root = document.documentElement;
            const preset = nextSettings.animationPreset ?? 'fade';
            const speed = nextSettings.animationSpeed ?? 'normal';
            if (root.dataset.panelMotion !== preset || root.dataset.panelMotionSpeed !== speed) {
                // Restart the page animation so speed changes are visible without reloading the preview.
                root.dataset.panelMotion = 'off';
                root.getBoundingClientRect();
                root.dataset.panelMotionSpeed = speed;
                root.dataset.panelMotion = preset;
            }

            previewColorKeys.forEach((key) => {
                const value = nextSettings[key];
                const channels = typeof value === 'string' ? toRgbChannels(value) : null;
                const property = `--color-${key.replace('color', '').toLowerCase()}`;
                if (channels) {
                    root.style.setProperty(property, channels);
                } else {
                    root.style.removeProperty(property);
                }
            });

            let paletteStyle = document.querySelector<HTMLStyleElement>('style[data-designify-preview-palette]');
            if (!paletteStyle) {
                paletteStyle = document.createElement('style');
                paletteStyle.dataset.designifyPreviewPalette = '';
                document.head.append(paletteStyle);
            }

            const paletteDeclarations = (suffix: '' | 'L') =>
                previewPaletteSteps
                    .map((step) => {
                        const value = nextSettings[`color${step}${suffix}`];
                        const channels = typeof value === 'string' ? toRgbChannels(value) : null;

                        return channels ? `--color-${step}: ${channels}` : null;
                    })
                    .filter(Boolean)
                    .join(';');

            paletteStyle.textContent = `:root { ${paletteDeclarations('L')} } .dark { ${paletteDeclarations('')} }`;

            const background = typeof nextSettings.background === 'string' ? nextSettings.background.trim() : '';
            root.style.setProperty(
                '--background',
                background && background !== 'none' ? `url(${JSON.stringify(background)})` : 'none',
            );
            const opacity = Number(nextSettings.backgroundOverlayOpacity ?? 85);
            const overlayOpacity =
                nextSettings.backgroundOverlay === false
                    ? 0
                    : (Number.isFinite(opacity) ? Math.max(0, Math.min(100, opacity)) : 85) / 100;
            const overlayColor = toRgbChannels(nextSettings.backgroundOverlayColor ?? '') ?? 'var(--color-950)';
            const gradientEnabled = nextSettings.backgroundOverlayStyle === 'gradient';
            const overlayColorEnd = gradientEnabled
                ? (toRgbChannels(nextSettings.backgroundOverlayColorEnd ?? '') ?? overlayColor)
                : overlayColor;
            const directions = [
                'to bottom',
                'to top',
                'to right',
                'to left',
                'to bottom right',
                'to bottom left',
                'to top right',
                'to top left',
            ];
            const direction =
                typeof nextSettings.backgroundOverlayDirection === 'string' &&
                directions.includes(nextSettings.backgroundOverlayDirection)
                    ? nextSettings.backgroundOverlayDirection
                    : 'to bottom';

            root.style.setProperty('--background-overlay-opacity', String(overlayOpacity));
            root.style.setProperty('--background-overlay-color', overlayColor);
            root.style.setProperty('--background-overlay-color-end', overlayColorEnd);
            root.style.setProperty(
                '--background-overlay-image',
                `linear-gradient(
                    ${direction},
                    rgb(${overlayColor} / ${overlayOpacity}),
                    rgb(${overlayColorEnd} / ${overlayOpacity})
                )`,
            );

            const backgroundSizes = ['cover', 'contain', 'auto'];
            const backgroundPositions = [
                'center',
                'top',
                'right',
                'bottom',
                'left',
                'top right',
                'top left',
                'bottom right',
                'bottom left',
            ];
            const backgroundRepeats = ['no-repeat', 'repeat', 'repeat-x', 'repeat-y'];
            const backgroundAttachments = ['fixed', 'scroll'];
            const surfaceOpacity = Number(nextSettings.backgroundSurfaceOpacity ?? 12);
            root.style.setProperty(
                '--background-size',
                backgroundSizes.includes(String(nextSettings.backgroundSize))
                    ? String(nextSettings.backgroundSize)
                    : 'cover',
            );
            root.style.setProperty(
                '--background-position',
                backgroundPositions.includes(String(nextSettings.backgroundPosition))
                    ? String(nextSettings.backgroundPosition)
                    : 'center',
            );
            root.style.setProperty(
                '--background-repeat',
                backgroundRepeats.includes(String(nextSettings.backgroundRepeat))
                    ? String(nextSettings.backgroundRepeat)
                    : 'no-repeat',
            );
            root.style.setProperty(
                '--background-attachment',
                backgroundAttachments.includes(String(nextSettings.backgroundAttachment))
                    ? String(nextSettings.backgroundAttachment)
                    : 'fixed',
            );
            root.style.setProperty(
                '--background-surface-strength',
                String((Number.isFinite(surfaceOpacity) ? Math.max(0, Math.min(100, surfaceOpacity)) : 12) / 100),
            );

            const surfaceStyles = ['solid', 'glass'];
            const surfaceStyle = surfaceStyles.includes(String(nextSettings.surfaceStyle))
                ? String(nextSettings.surfaceStyle)
                : 'solid';
            const surfaceBlur = Number(nextSettings.surfaceBlur ?? 12);
            root.dataset.surfaceStyle = surfaceStyle;
            root.style.setProperty(
                '--background-surface-blur',
                `${surfaceStyle === 'glass' ? (Number.isFinite(surfaceBlur) ? Math.max(0, Math.min(24, surfaceBlur)) : 12) : 0}px`,
            );

            const cardStyles = ['standard', 'flat', 'raised'];
            const cardHoverEffects = ['none', 'lift', 'glow'];
            const buttonStyles = ['solid', 'soft', 'outline'];
            const buttonShapes = ['inherit', 'rounded', 'pill', 'square'];
            root.dataset.cardStyle = cardStyles.includes(String(nextSettings.cardStyle))
                ? String(nextSettings.cardStyle)
                : 'standard';
            root.dataset.cardHover = cardHoverEffects.includes(String(nextSettings.cardHoverEffect))
                ? String(nextSettings.cardHoverEffect)
                : 'none';
            root.dataset.buttonStyle = buttonStyles.includes(String(nextSettings.buttonStyle))
                ? String(nextSettings.buttonStyle)
                : 'solid';
            root.dataset.buttonShape = buttonShapes.includes(String(nextSettings.buttonShape))
                ? String(nextSettings.buttonShape)
                : 'inherit';

            const interfaceScale = Number(nextSettings.interfaceScale ?? 100);
            const validScale = [90, 95, 100, 105, 110].includes(interfaceScale) ? interfaceScale : 100;
            root.style.setProperty('--designify-interface-scale', String(validScale / 100));

            const headingWeights = [400, 500, 600, 700];
            const headingWeight = Number(nextSettings.headingFontWeight ?? 500);
            root.style.setProperty(
                '--designify-heading-font-weight',
                String(headingWeights.includes(headingWeight) ? headingWeight : 500),
            );

            const lineHeights: Record<string, string> = { compact: '1.35', normal: '1.375', relaxed: '1.75' };
            const letterSpacings: Record<string, string> = { tight: '-0.01em', normal: '0.015em', wide: '0.04em' };
            root.style.setProperty(
                '--designify-body-line-height',
                lineHeights[String(nextSettings.bodyLineHeight)] ?? '1.375',
            );
            root.style.setProperty(
                '--designify-letter-spacing',
                letterSpacings[String(nextSettings.letterSpacing)] ?? '0.015em',
            );

            if (typeof nextSettings.radius === 'string' && CSS.supports('border-radius', nextSettings.radius)) {
                root.style.setProperty('--radius', nextSettings.radius);
            } else {
                root.style.removeProperty('--radius');
            }
            if (typeof nextSettings.fontFamily === 'string' && nextSettings.fontFamily.length > 0) {
                const fontFamily = nextSettings.fontFamily.replaceAll('+', ' ');
                const encodedFamily = encodeURIComponent(fontFamily).replaceAll('%20', '+');
                let fontStylesheet = document.querySelector<HTMLLinkElement>('link[data-designify-font]');
                if (!fontStylesheet) {
                    fontStylesheet = document.createElement('link');
                    fontStylesheet.rel = 'stylesheet';
                    fontStylesheet.dataset.designifyFont = '';
                    document.head.append(fontStylesheet);
                }
                const fontUrl = `https://fonts.googleapis.com/css2?family=${encodedFamily}:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap`;
                if (fontStylesheet.href !== fontUrl) fontStylesheet.href = fontUrl;
                root.style.setProperty('--font-family', `"${fontFamily}", sans-serif`);
            } else {
                root.style.removeProperty('--font-family');
                const fontStylesheet = document.querySelector<HTMLLinkElement>('link[data-designify-font]');
                if (fontStylesheet && savedFontUrl) fontStylesheet.href = savedFontUrl;
            }
            const headingFonts = [
                'IBM+Plex+Sans',
                'Inter',
                'Poppins',
                'Roboto',
                'Manrope',
                'DM+Sans',
                'Space+Grotesk',
                'Nunito+Sans',
                'Cairo',
                'Noto+Sans',
            ];
            const headingFont = String(nextSettings.headingFontFamily ?? 'IBM+Plex+Sans');
            if (headingFonts.includes(headingFont)) {
                const family = headingFont.replaceAll('+', ' ');
                const encodedFamily = encodeURIComponent(family).replaceAll('%20', '+');
                let headingStylesheet = document.querySelector<HTMLLinkElement>('link[data-designify-heading-font]');
                if (!headingStylesheet) {
                    headingStylesheet = document.createElement('link');
                    headingStylesheet.rel = 'stylesheet';
                    headingStylesheet.dataset.designifyHeadingFont = '';
                    document.head.append(headingStylesheet);
                }
                const fontUrl = `https://fonts.googleapis.com/css2?family=${encodedFamily}:wght@400;500;600;700&display=swap`;
                if (headingStylesheet.href !== fontUrl) headingStylesheet.href = fontUrl;
                root.style.setProperty('--heading-font-family', `"${family}", sans-serif`);
            } else {
                root.style.removeProperty('--heading-font-family');
                const headingStylesheet = document.querySelector<HTMLLinkElement>('link[data-designify-heading-font]');
                if (headingStylesheet && savedHeadingFontUrl) headingStylesheet.href = savedHeadingFontUrl;
            }

            window.dispatchEvent(new Event('designifychange'));
        };

        window.addEventListener('message', handlePreviewUpdate);
        window.parent.postMessage({ type: 'reviactyl:designify-preview-ready' }, window.location.origin);

        return () => window.removeEventListener('message', handlePreviewUpdate);
    }, []);

    return null;
};

const PanelRoutes = () => {
    const navigation = useNavigation();
    const { serverEntry } = useLoaderData<PanelRouteData | null>() ?? {};
    const serverId = useMatch('/server/:id/*')?.params.id;

    return (
        <>
            <ProgressBar navigating={navigation.state !== 'idle'} />
            <SubuserPreviewProvider>
                <SubuserPreviewFrame>
                    <Routes>
                        <Route
                            path='/auth/*'
                            element={
                                <Spinner.Suspense>
                                    <AuthenticationRouter />
                                </Spinner.Suspense>
                            }
                        />
                        <Route
                            path='/server/:id/*'
                            element={
                                <AuthenticatedRoute>
                                    <Spinner.Suspense>
                                        <ServerContext.Provider
                                            key={serverId}
                                            runtimeModel={serverEntry?.id === serverId ? serverEntry : undefined}
                                        >
                                            <ServerRouter />
                                        </ServerContext.Provider>
                                    </Spinner.Suspense>
                                </AuthenticatedRoute>
                            }
                        />
                        <Route
                            path='/status/:id/*'
                            element={
                                <Spinner.Suspense>
                                    <PublicServerStatus />
                                </Spinner.Suspense>
                            }
                        />
                        <Route
                            path='/*'
                            element={
                                <AuthenticatedRoute>
                                    <Spinner.Suspense>
                                        <DashboardRouter />
                                    </Spinner.Suspense>
                                </AuthenticatedRoute>
                            }
                        />
                        <Route path='*' element={<NotFound />} />
                    </Routes>
                </SubuserPreviewFrame>
            </SubuserPreviewProvider>
        </>
    );
};

const router = createBrowserRouter(
    [
        {
            id: 'panel',
            path: '*',
            loader: ({ request }) =>
                prepareNavigation(
                    new URL(request.url),
                    router.state.location.pathname,
                    store.getState().user.data?.uuid,
                    request.signal,
                ),
            shouldRevalidate: ({ currentUrl, nextUrl }) =>
                !nextUrl.pathname.startsWith('/auth/') && currentUrl.pathname !== nextUrl.pathname,
            element: <PanelRoutes />,
        },
    ],
    { hydrationData: { loaderData: { panel: null } } },
);
registerRouter(router);
watchPageData(router);

/**
 * Renders the application shell, global providers, and route tree.
 *
 * @returns The configured application interface.
 */

function App() {
    const { PanelUser, SiteConfiguration, PanelConfiguration } = window as ExtendedWindow;
    if (PanelUser && !store.getState().user.data) {
        store.getActions().user.setUserData(rawUserToUserData(PanelUser));
    }

    if (!store.getState().settings.data) {
        store.getActions().settings.setSettings(SiteConfiguration!);
    }

    if (!store.getState().designify.data) {
        store.getActions().designify.setDesignify(PanelConfiguration!);
    }

    return (
        <Theme>
            <StoreProvider store={store}>
                <DesignifyMotionProvider>
                    <DesignifyPreviewBridge />
                    <LocaleLoader />
                    <div className='mx-auto w-auto'>
                        <RouterProvider router={router} />
                    </div>
                </DesignifyMotionProvider>
            </StoreProvider>
        </Theme>
    );
}

export { App };
