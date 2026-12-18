<?php

return [
    'site_title' => 'Reviactyl',
    'site_description' => 'Our official control panel made better with Reviactyl.',
    'site_image' => '/reviactyl/logo.png',
    'site_favicon' => '/reviactyl/icon.png',
    'site_color' => '#3b82f6',

    'colorPrimary' => '#3b82f6',
    'colorSuccess' => '#3D8F1F',
    'colorDanger' => '#8F1F20',
    'colorSecondary' => '#2B2B40',

    'color50' => '#fafafa',
    'color100' => '#f4f4f5',
    'color200' => '#e4e4e7',
    'color300' => '#d4d4d8',
    'color400' => '#9f9fa9',
    'color500' => '#71717b',
    'color600' => '#52525c',
    'color700' => '#3f3f46',
    'color800' => '#27272a',
    'color900' => '#18181b',
    'color950' => '#09090b',

    'color50L' => '#09090b',
    'color100L' => '#18181b',
    'color200L' => '#27272a',
    'color300L' => '#3f3f46',
    'color400L' => '#52525c',
    'color500L' => '#71717b',
    'color600L' => '#9f9fa9',
    'color700L' => '#d4d4d8',
    'color800L' => '#e4e4e7',
    'color900L' => '#f4f4f5',
    'color950L' => '#fafafa',

    'sidebarLogout' => false,
    'sidebarButtons' => '[]',
    'background' => 'none',
    'backgroundScope' => 'page',
    'backgroundOverlay' => true,
    'backgroundOverlayOpacity' => 85,
    'backgroundOverlayColor' => '',
    'backgroundOverlayStyle' => 'solid',
    'backgroundOverlayColorEnd' => '',
    'backgroundOverlayDirection' => 'to bottom',
    'backgroundSize' => 'cover',
    'backgroundPosition' => 'center',
    'backgroundRepeat' => 'no-repeat',
    'backgroundAttachment' => 'fixed',
    'backgroundSurfaceOpacity' => 12,
    'radius' => '15px',
    'allocationBlur' => true,
    'fontFamily' => 'Poppins',
    'animationPreset' => 'fade',
    'animationSpeed' => 'normal',

    'defaultTheme' => 'system',
    'disableAnimations' => false,

    'customCopyright' => true,
    'copyright' => 'Designed with [Designify](https://reviactyl.app/designify)',

    'isUnderMaintenance' => false,
    'maintenance' => 'We are currently under maintenance. Kindly check back later!',

    'errors' => [
        '403' => [
            'title' => 'Access Forbidden',
            'message' => 'You do not have permission to access this resource. Please contact the administrator if you believe this is an error.',
            'button' => 'Back to Dashboard',
            'image' => '',
            'color' => '#f59e0b',
        ],
        '404' => [
            'title' => 'Page Not Found',
            'message' => 'The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.',
            'button' => 'Back to Dashboard',
            'image' => '',
            'color' => '#3b82f6',
        ],
        '500' => [
            'title' => 'Internal Server Error',
            'message' => 'We encountered an error while processing your request. Please try again later or contact support if the problem persists.',
            'button' => 'Try Again',
            'image' => '',
            'color' => '#ef4444',
        ],
    ],

    'alwaysShowKillButton' => false,

    'cardType' => 'grid',
    'cardIconStyle' => 'classic',
    'cardIconSize' => 'standard',
    'fileLayout' => 'list',
    'serverOrganization' => 'categories',

    'layoutType' => 'modern',

    'headerStyle' => 'classic',

    'avatarType' => 'gravatar',
];
