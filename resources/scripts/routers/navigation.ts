import type { MouseEvent } from 'react';
import type { createBrowserRouter } from 'react-router-dom';
import { isNavigationPress } from './pageData';

let router: ReturnType<typeof createBrowserRouter>;

export const registerRouter = (value: typeof router) => {
    router = value;
};

export const navigateToLogin = () => router.navigate('/auth/login', { replace: true, flushSync: true });

export const transitionOnLinkClick = (event: MouseEvent<HTMLAnchorElement>) => {
    if (
        typeof document.startViewTransition !== 'function' ||
        document.documentElement.dataset.panelMotion === 'off' ||
        document.documentElement.hasAttribute('data-reduced-motion') ||
        window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
        !isNavigationPress(event)
    ) {
        return;
    }

    event.preventDefault();
    const { pathname, search, hash } = event.currentTarget;
    void router.navigate(pathname + search + hash, { viewTransition: true, state: { panelRouteTransition: true } });
};
