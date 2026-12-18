import React, { useState, useEffect, useId, useRef } from 'react';
import i18n from '@/i18n';
import Select from '@/reviactyl/elements/Select';
import { useTranslation } from 'react-i18next';
import { useStoreState } from 'easy-peasy';
import useAccountPreference from '@/plugins/useAccountPreference';
import { ApplicationStore } from '@/state';
import getLanguageList, { type LanguageInfo } from '@/api/getLanguageList';
import { applyDocumentDirection } from '@/lib/rtl';

const LanguageSwitcher = ({ initialLanguages }: { initialLanguages?: Record<string, LanguageInfo> }) => {
    const id = useId();
    const { t } = useTranslation('dashboard/account');
    const user = useStoreState((state: ApplicationStore) => state.user.data);
    const serverLocale = useStoreState((state: any) => state.settings.data?.locale || 'en');
    const savePreference = useAccountPreference();
    const [languages, setLanguages] = useState<Record<string, LanguageInfo>>(initialLanguages ?? {});
    const [pendingLang, setPendingLang] = useState<string | null>(null);
    const requestGeneration = useRef(0);
    const currentLang = pendingLang ?? (user?.language && user.language !== 'geo' ? user.language : serverLocale);

    useEffect(() => {
        if (initialLanguages) return;
        let active = true;
        void getLanguageList().then((langs) => active && setLanguages(langs));
        return () => {
            active = false;
        };
    }, [initialLanguages]);

    const handleChange = async (e: React.ChangeEvent<HTMLSelectElement>) => {
        const newLang = e.target.value;
        const generation = ++requestGeneration.current;

        setPendingLang(newLang);
        if (user) {
            try {
                await savePreference('language', newLang);
                if (generation === requestGeneration.current) {
                    setPendingLang(null);
                }
            } catch (error) {
                if (generation === requestGeneration.current) {
                    setPendingLang(null);
                }
                console.error('Failed to update language:', error);
            }
        } else {
            setPendingLang(null);
            i18n.changeLanguage(newLang);
        }
    };

    return (
        <div className='flex flex-col gap-2 mb-2 sm:flex-row sm:justify-between sm:items-center'>
            <label htmlFor={id} className='min-w-0 flex-1'>
                {t('overview.language')}
            </label>
            <Select id={id} className='pe-15! w-full min-w-0 sm:w-auto!' value={currentLang} onChange={handleChange}>
                {Object.entries(languages).map(([code, info]) => (
                    <option key={code} value={code}>
                        {info.name}
                    </option>
                ))}
            </Select>
        </div>
    );
};

export default LanguageSwitcher;

export const LocaleLoader = () => {
    // For logged-in users use their stored language preference.
    // For guests fall back to the server-detected locale (set by LanguageMiddleware
    // via GeoIP and stored in SiteConfiguration), not hard-coded 'en'.
    const userLanguage = useStoreState((state: any) => state.user.data?.language);
    const serverLocale = useStoreState((state: any) => state.settings.data?.locale || 'en');
    const effectiveLanguage = userLanguage && userLanguage !== 'geo' ? userLanguage : serverLocale;

    useEffect(() => {
        if (effectiveLanguage && effectiveLanguage !== i18n.language) {
            i18n.changeLanguage(effectiveLanguage);
        }
    }, [effectiveLanguage]);

    useEffect(() => {
        applyDocumentDirection(i18n.language);

        const handleLanguageChanged = (lng: string) => applyDocumentDirection(lng);
        i18n.on('languageChanged', handleLanguageChanged);
        return () => i18n.off('languageChanged', handleLanguageChanged);
    }, []);

    return null;
};
