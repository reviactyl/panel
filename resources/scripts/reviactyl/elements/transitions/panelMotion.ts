export const getPanelMotion = () => {
    const style = getComputedStyle(document.documentElement);
    const cssDuration = style.getPropertyValue('--panel-motion-duration').trim();
    const duration = Number.parseFloat(cssDuration) || 0;

    return {
        duration: cssDuration.endsWith('ms') ? duration : duration * 1000,
        y: Number.parseFloat(style.getPropertyValue('--panel-motion-offset')) || 0,
        scale: Number.parseFloat(style.getPropertyValue('--panel-motion-scale')) || 1,
    };
};
