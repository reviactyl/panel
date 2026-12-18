@php
    $bodyFontFamily = str_replace('+', ' ', $panelConfiguration['fontFamily']);
    $headingFontFamily = str_replace('+', ' ', $panelConfiguration['headingFontFamily']);
    $bodyFontUrl = 'https://fonts.googleapis.com/css2?family=' . urlencode($bodyFontFamily) . ':wght@400;500;600;700&display=swap';
    $headingFontUrl = 'https://fonts.googleapis.com/css2?family=' . urlencode($headingFontFamily) . ':wght@400;500;600;700&display=swap';
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" data-designify-font href="{{ $bodyFontUrl }}">
<link rel="stylesheet" data-designify-heading-font href="{{ $headingFontUrl }}">
<style>
    {!! file_get_contents(resource_path('css/panel-motion.css')) !!}

    :root {
        color-scheme: light;
        --error-background: {{ config('designify.color950L', '#fafafa') }};
        --error-text: {{ config('designify.color100L', '#18181b') }};
        --error-muted: {{ config('designify.color300L', '#3f3f46') }};
        --error-on-accent: #fff;
        --designify-interface-scale: {{ $panelConfiguration['interfaceScale'] / 100 }};
        --designify-heading-font-weight: {{ $panelConfiguration['headingFontWeight'] }};
        --designify-body-line-height: {{ ['compact' => '1.35', 'normal' => '1.375', 'relaxed' => '1.75'][$panelConfiguration['bodyLineHeight']] }};
        --designify-letter-spacing: {{ ['tight' => '-0.01em', 'normal' => '0.015em', 'wide' => '0.04em'][$panelConfiguration['letterSpacing']] }};
        --designify-body-font-family: "{{ $bodyFontFamily }}", sans-serif;
        --designify-heading-font-family: "{{ $headingFontFamily }}", sans-serif;
    }
    :root.dark {
        color-scheme: dark;
        --error-background: {{ config('designify.color950', '#09090b') }};
        --error-text: {{ config('designify.color100', '#f4f4f5') }};
        --error-muted: {{ config('designify.color300', '#d4d4d8') }};
    }
    html { font-size: calc(100% * var(--designify-interface-scale, 1)); }
    body {
        font-family: var(--designify-body-font-family);
        letter-spacing: var(--designify-letter-spacing, 0.015em);
        line-height: var(--designify-body-line-height, 1.375);
    }
    :root h1, :root h2, :root h3, :root h4, :root h5, :root h6 {
        font-family: var(--designify-heading-font-family);
        font-weight: var(--designify-heading-font-weight, 500);
    }
    :root[data-button-shape='rounded'] [data-designify-error-button] { border-radius: 0.5rem; }
    :root[data-button-shape='pill'] [data-designify-error-button] { border-radius: 9999px; }
    :root[data-button-shape='square'] [data-designify-error-button] { border-radius: 0.25rem; }
    :root[data-button-style='soft'] [data-designify-error-button] {
        color: var(--designify-error-color);
        background-color: color-mix(in srgb, var(--designify-error-color) 16%, transparent);
        border: 1px solid color-mix(in srgb, var(--designify-error-color) 35%, transparent);
    }
    :root[data-button-style='outline'] [data-designify-error-button] {
        color: var(--designify-error-color);
        background-color: transparent;
        border: 1px solid var(--designify-error-color);
    }
</style>
<script>
    (() => {
        const root = document.documentElement;
        root.dataset.panelMotion = @js($panelConfiguration['animationPreset']);
        root.dataset.panelMotionSpeed = @js($panelConfiguration['animationSpeed']);
        root.dataset.buttonStyle = @js($panelConfiguration['buttonStyle']);
        root.dataset.buttonShape = @js($panelConfiguration['buttonShape']);
        root.toggleAttribute('data-reduced-motion', @js($panelConfiguration['disableAnimations']));
        const media = matchMedia('(prefers-color-scheme: dark)');
        const update = () => {
            let theme = 'system';
            try { theme = localStorage.getItem('theme') || 'system'; } catch {}
            root.classList.toggle('dark', theme === 'dark' || (theme === 'system' && media.matches));
            const hex = getComputedStyle(root).getPropertyValue('--designify-error-color').trim().replace('#', '');
            const expanded = hex.length === 3 ? hex.split('').map((value) => value + value).join('') : hex;
            if (!/^[\da-f]{6}$/i.test(expanded)) return;
            const channels = expanded.match(/.{2}/g).map((value) => parseInt(value, 16) / 255);
            const luminance = channels.map((value) => value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4)
                .reduce((sum, value, index) => sum + value * [0.2126, 0.7152, 0.0722][index], 0);
            root.style.setProperty('--error-on-accent', luminance > 0.179 ? '#000' : '#fff');
        };
        update();
        media.addEventListener('change', update);
        window.addEventListener('designifychange', update);
    })();
</script>
