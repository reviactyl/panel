import { updateThemeColors } from '@/lib/themeColors';
import { type ReactNode, useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { FaDesktop, FaMoon, FaSun } from 'react-icons/fa6';
import type { DesignifySettings } from '@/state/designify';
import styles from './Theme.module.css';

type Theme = 'light' | 'dark' | 'system';

interface ThemeProps {
    children: ReactNode;
}

const getDefaultTheme = (): Theme => {
    const panelConfiguration = (window as Window & { PanelConfiguration?: DesignifySettings }).PanelConfiguration;
    const configured = panelConfiguration?.defaultTheme;

    return configured === 'light' || configured === 'dark' || configured === 'system' ? configured : 'system';
};

const getStoredTheme = (): Theme => {
    const stored = localStorage.getItem('theme');

    return stored === 'light' || stored === 'dark' || stored === 'system' ? stored : getDefaultTheme();
};

const applyTheme = (theme: Theme) => {
    const root = document.documentElement;
    const background = getComputedStyle(root).getPropertyValue('--background').trim();

    root.toggleAttribute('data-wallpaper', background !== '' && background !== 'none');
    const panelConfiguration = (window as Window & { PanelConfiguration?: DesignifySettings }).PanelConfiguration;
    root.toggleAttribute('data-wallpaper-surfaces', panelConfiguration?.backgroundScope === 'all');
    root.toggleAttribute('data-reduced-motion', panelConfiguration?.disableAnimations === true);

    root.classList.remove('light', 'dark');

    if (theme === 'system') {
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        root.classList.add(prefersDark ? 'dark' : 'light');
    } else {
        root.classList.add(theme);
    }

    updateThemeColors();
};

export const Theme = ({ children }: ThemeProps) => {
    const [theme, setTheme] = useState<Theme>('system');

    useEffect(() => {
        const storedTheme = getStoredTheme();

        setTheme(storedTheme);
        applyTheme(storedTheme);
    }, []);

    useEffect(() => {
        const handleThemeChange = () => {
            const storedTheme = getStoredTheme();

            setTheme(storedTheme);
            applyTheme(storedTheme);
        };

        window.addEventListener('themechange', handleThemeChange);
        window.addEventListener('designifychange', handleThemeChange);

        return () => {
            window.removeEventListener('themechange', handleThemeChange);
            window.removeEventListener('designifychange', handleThemeChange);
        };
    }, []);

    useEffect(() => {
        if (theme !== 'system') return;

        const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');

        const handleChange = () => applyTheme('system');

        mediaQuery.addEventListener('change', handleChange);

        return () => mediaQuery.removeEventListener('change', handleChange);
    }, [theme]);

    return <>{children}</>;
};

export const ThemeToggle = () => {
    const { t } = useTranslation('dashboard/account');
    const [theme, setTheme] = useState<Theme>('system');

    useEffect(() => {
        const syncTheme = () => setTheme(getStoredTheme());
        syncTheme();

        window.addEventListener('themechange', syncTheme);
        window.addEventListener('designifychange', syncTheme);

        return () => {
            window.removeEventListener('themechange', syncTheme);
            window.removeEventListener('designifychange', syncTheme);
        };
    }, []);

    const changeTheme = (value: Theme) => {
        setTheme(value);
        localStorage.setItem('theme', value);
        applyTheme(value);
        window.dispatchEvent(new Event('themechange'));
    };

    return (
        <div className='flex items-center justify-between mb-2'>
            <p className='flex-1'>{t('overview.theme-toggle')}</p>

            <div className='flex items-center rounded-ui border border-gray-700 overflow-hidden'>
                <button
                    type='button'
                    aria-label={t('overview.theme-light')}
                    aria-pressed={theme === 'light'}
                    onClick={() => changeTheme('light')}
                    className={[
                        styles.choice,
                        'flex items-center justify-center px-3 py-1.5 text-sm transition-colors',
                        theme === 'light' ? 'bg-reviactyl text-on-primary' : 'text-gray-300 hover:bg-gray-800',
                    ].join(' ')}
                >
                    <FaSun aria-hidden='true' className='w-4 h-4' />
                </button>

                <button
                    type='button'
                    aria-label={t('overview.theme-dark')}
                    aria-pressed={theme === 'dark'}
                    onClick={() => changeTheme('dark')}
                    className={[
                        styles.choice,
                        'flex items-center justify-center px-3 py-1.5 text-sm transition-colors border-x border-gray-600',
                        theme === 'dark' ? 'bg-reviactyl text-on-primary' : 'text-gray-300 hover:bg-gray-800',
                    ].join(' ')}
                >
                    <FaMoon aria-hidden='true' className='w-4 h-4' />
                </button>

                <button
                    type='button'
                    aria-label={t('overview.theme-system')}
                    aria-pressed={theme === 'system'}
                    onClick={() => changeTheme('system')}
                    className={[
                        styles.choice,
                        'flex items-center justify-center px-3 py-1.5 text-sm transition-colors',
                        theme === 'system' ? 'bg-reviactyl text-on-primary' : 'text-gray-300 hover:bg-gray-800',
                    ].join(' ')}
                >
                    <FaDesktop aria-hidden='true' className='w-4 h-4' />
                </button>
            </div>
        </div>
    );
};
