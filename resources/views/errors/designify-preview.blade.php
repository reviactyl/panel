@if (request()->is('preview/*'))
    <script>
        (() => {
            const status = @js((string) $status);
            const defaultColors = {
                403: '#f59e0b',
                404: '#3b82f6',
                500: '#ef4444',
            };
            const palette = document.createElement('style');
            palette.textContent = ':root {} :root.dark {}';
            document.head.append(palette);

            window.addEventListener('message', (event) => {
                if (event.origin !== window.location.origin || event.source !== window.parent) return;
                if (event.data?.type !== 'reviactyl:designify-preview') return;

                const preview = event.data.settings;
                if (!preview) return;

                const root = document.documentElement;
                if (typeof preview.disableAnimations === 'boolean') {
                    root.toggleAttribute('data-reduced-motion', preview.disableAnimations);
                }
                if (['solid', 'soft', 'outline'].includes(preview.buttonStyle)) {
                    root.dataset.buttonStyle = preview.buttonStyle;
                }
                if (['inherit', 'rounded', 'pill', 'square'].includes(preview.buttonShape)) {
                    root.dataset.buttonShape = preview.buttonShape;
                }
                const scale = Number(preview.interfaceScale ?? 100);
                root.style.setProperty('--designify-interface-scale', String([90, 95, 100, 105, 110].includes(scale) ? scale / 100 : 1));
                const weight = Number(preview.headingFontWeight ?? 500);
                root.style.setProperty('--designify-heading-font-weight', String([400, 500, 600, 700].includes(weight) ? weight : 500));
                const lineHeights = { compact: '1.35', normal: '1.375', relaxed: '1.75' };
                const letterSpacings = { tight: '-0.01em', normal: '0.015em', wide: '0.04em' };
                root.style.setProperty('--designify-body-line-height', lineHeights[preview.bodyLineHeight] ?? '1.375');
                root.style.setProperty('--designify-letter-spacing', letterSpacings[preview.letterSpacing] ?? '0.015em');

                const bodyFonts = ['Poppins', 'Inter', 'Roboto', 'Cairo', 'Google+Sans', 'Playpen+Sans+Arabic', 'Noto+Sans'];
                if (bodyFonts.includes(preview.fontFamily)) {
                    const family = preview.fontFamily.replaceAll('+', ' ');
                    const encoded = encodeURIComponent(family).replaceAll('%20', '+');
                    const link = document.querySelector('link[data-designify-font]');
                    if (link) link.href = `https://fonts.googleapis.com/css2?family=${encoded}:wght@400;500;600;700&display=swap`;
                    root.style.setProperty('--designify-body-font-family', `"${family}", sans-serif`);
                }

                const headingFonts = ['IBM+Plex+Sans', 'Inter', 'Poppins', 'Roboto', 'Manrope', 'DM+Sans', 'Space+Grotesk', 'Nunito+Sans', 'Cairo', 'Noto+Sans'];
                if (headingFonts.includes(preview.headingFontFamily)) {
                    const family = preview.headingFontFamily.replaceAll('+', ' ');
                    const encoded = encodeURIComponent(family).replaceAll('%20', '+');
                    const link = document.querySelector('link[data-designify-heading-font]');
                    if (link) link.href = `https://fonts.googleapis.com/css2?family=${encoded}:wght@400;500;600;700&display=swap`;
                    root.style.setProperty('--designify-heading-font-family', `"${family}", sans-serif`);
                }

                const preset = preview.animationPreset ?? root.dataset.panelMotion;
                const speed = preview.animationSpeed ?? root.dataset.panelMotionSpeed;
                if (root.dataset.panelMotion !== preset || root.dataset.panelMotionSpeed !== speed) {
                    root.dataset.panelMotion = 'off';
                    root.getBoundingClientRect();
                    root.dataset.panelMotionSpeed = speed;
                    root.dataset.panelMotion = preset;
                }

                ['L', ''].forEach((suffix, index) => {
                    const style = palette.sheet.cssRules[index].style;
                    Object.entries({ 950: 'background', 100: 'text', 300: 'muted' }).forEach(([shade, name]) => {
                        const color = preview[`color${shade}${suffix}`];
                        if (typeof color === 'string' && color.length > 0) {
                            style.setProperty(`--error-${name}`, color);
                        }
                    });
                });

                const settings = preview.errors?.[status];
                if (!settings) return;

                const title = document.querySelector('[data-designify-error-title]');
                const message = document.querySelector('[data-designify-error-message]');
                const button = document.querySelector('[data-designify-error-button]');
                const image = document.querySelector('[data-designify-error-image]');
                const code = document.querySelector('[data-designify-error-code]');

                if (title && typeof settings.title === 'string') title.textContent = settings.title;
                if (message && typeof settings.message === 'string') message.textContent = settings.message;
                if (button && typeof settings.button === 'string') button.textContent = settings.button;
                if (typeof settings.color === 'string' && settings.color.length > 0) {
                    document.documentElement.style.setProperty('--designify-error-color', settings.color);
                } else {
                    document.documentElement.style.setProperty('--designify-error-color', defaultColors[status]);
                }
                window.dispatchEvent(new Event('designifychange'));
                if (image) {
                    const hasImage = typeof settings.image === 'string' && settings.image.length > 0;
                    if (hasImage) {
                        image.src = settings.image;
                    } else {
                        image.removeAttribute('src');
                    }
                    image.classList.toggle('hidden', !hasImage);
                    if (code) {
                        code.classList.toggle('hidden', hasImage);
                        code.classList.toggle('flex', !hasImage);
                    }
                }
            });

            window.parent.postMessage({ type: 'reviactyl:designify-preview-ready' }, window.location.origin);
        })();
    </script>
@endif
