import { action, Action } from 'easy-peasy';

export interface DesignifySidebarButton {
    label: string;
    url: string;
    newTab: boolean;
}

export interface DesignifySettings {
    animationPreset?: 'off' | 'fade' | 'slide' | 'scale';
    animationSpeed?: 'fast' | 'normal' | 'slow';
    background?: string;
    backgroundScope?: 'page' | 'all';
    backgroundOverlay?: boolean;
    backgroundOverlayOpacity?: number;
    backgroundOverlayColor?: string;
    backgroundOverlayStyle?: 'solid' | 'gradient';
    backgroundOverlayColorEnd?: string;
    backgroundOverlayDirection?:
        | 'to bottom'
        | 'to top'
        | 'to right'
        | 'to left'
        | 'to bottom right'
        | 'to bottom left'
        | 'to top right'
        | 'to top left';
    backgroundSize?: 'cover' | 'contain' | 'auto';
    backgroundPosition?:
        'center' | 'top' | 'right' | 'bottom' | 'left' | 'top right' | 'top left' | 'bottom right' | 'bottom left';
    backgroundRepeat?: 'no-repeat' | 'repeat' | 'repeat-x' | 'repeat-y';
    backgroundAttachment?: 'fixed' | 'scroll';
    backgroundSurfaceOpacity?: number;
    palettePreset?: 'blue' | 'violet' | 'emerald' | 'rose' | 'amber' | 'cyan' | 'slate' | 'custom';
    surfaceStyle?: 'solid' | 'glass';
    surfaceBlur?: number;
    cardStyle?: 'standard' | 'flat' | 'raised';
    cardHoverEffect?: 'none' | 'lift' | 'glow';
    buttonStyle?: 'solid' | 'soft' | 'outline';
    buttonShape?: 'inherit' | 'rounded' | 'pill' | 'square';
    headingFontFamily?: string;
    interfaceScale?: 90 | 95 | 100 | 105 | 110;
    headingFontWeight?: 400 | 500 | 600 | 700;
    bodyLineHeight?: 'compact' | 'normal' | 'relaxed';
    letterSpacing?: 'tight' | 'normal' | 'wide';
    defaultTheme?: 'system' | 'light' | 'dark';
    disableAnimations?: boolean;
    customCopyright: boolean;
    copyright: string;
    isUnderMaintenance: boolean;
    maintenance: string;
    sidebarLogout: boolean;
    allocationBlur: boolean;
    sidebarButtons?: DesignifySidebarButton[];
    alwaysShowKillButton: boolean;
    cardType: 'grid' | 'row';
    cardIconStyle?: 'classic' | 'background';
    cardIconSize?: 'standard' | 'enlarged';
    fileLayout?: 'list' | 'grid';
    serverOrganization: 'categories' | 'folders';
    headerStyle?: 'classic' | 'modern';
    layoutType: 'modern' | 'classic' | 'compact' | 'accent';
}

export interface DesignifySettingsStore {
    data?: DesignifySettings;
    setDesignify: Action<DesignifySettingsStore, DesignifySettings>;
}

const designify: DesignifySettingsStore = {
    data: undefined,

    setDesignify: action((state, payload) => {
        state.data = payload;
    }),
};

export default designify;
