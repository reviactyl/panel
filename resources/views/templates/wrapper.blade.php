<!-- 
Reviactyl Panel (https://reviactyl.app/)
Copyright (c) Reviactyl™ and contributors

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
-->
<!DOCTYPE html>
<html
    data-panel-motion="{{ $panelConfiguration['animationPreset'] }}"
    data-panel-motion-speed="{{ $panelConfiguration['animationSpeed'] }}"
    data-surface-style="{{ $panelConfiguration['surfaceStyle'] }}"
    data-card-style="{{ $panelConfiguration['cardStyle'] }}"
    data-card-hover="{{ $panelConfiguration['cardHoverEffect'] }}"
    data-button-style="{{ $panelConfiguration['buttonStyle'] }}"
    data-button-shape="{{ $panelConfiguration['buttonShape'] }}"
>

<head>
    <title>{{ config('app.name', 'Reviactyl') }}</title>

    @section('meta')
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex">
        <meta name="title" content="{{ $panelConfiguration['site_title'] }}" />
        <meta name="description" content="{{ $panelConfiguration['site_description'] }}" />
        <link rel="icon" href="{{ $panelConfiguration['site_favicon'] }}">
        @if ($siteConfiguration['pwa'])
        <link rel="manifest" href="{{ url('manifest.json') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('favicons/apple-touch-icon.png') }}">
        <meta name="mobile-web-app-capable" content="yes">
        @endif
        <meta name="theme-color" content="{{ $panelConfiguration['site_color'] }}" />
        <meta property="og:type" content="website" />
        <meta property="og:url" content="{{ config('app.url', 'https://localhost') }}" />
        <meta property="og:title" content="{{ $panelConfiguration['site_title'] }}" />
        <meta property="og:description" content="{{ $panelConfiguration['site_description'] }}" />
        <meta property="og:image" content="{{ $panelConfiguration['site_image'] }}" />
    @show

    @section('user-data')
        @if (!is_null(Auth::user()))
            <script>
                window.PanelUser = {!! json_encode(Auth::user()->toVueObject()) !!};
            </script>
        @endif
        @if (!empty($siteConfiguration))
            <script>
                window.SiteConfiguration = {!! json_encode($siteConfiguration) !!};
            </script>
        @endif
        @if (!empty($panelConfiguration))
            <script>
                window.PanelConfiguration = {!! json_encode($panelConfiguration) !!};
            </script>
        @endif
        @include('templates.partials.prefetch')
        <script>
            window.SessionFlashes = {
                error: "{{ session('error') }}",
                success: "{{ session('success') }}",
                info: "{{ session('info') }}",
                warning: "{{ session('warning') }}",
            };
        </script>
        <script>
            window.SocialLoginConfiguration = {!! json_encode([
                'google' => config('panel.auth.google_enabled'),
                'discord' => config('panel.auth.discord_enabled'),
                'github' => config('panel.auth.github_enabled'),
            ]) !!};
        </script>
    @show
    @php
        $fontFamily = str_replace('+', ' ', $panelConfiguration['fontFamily']);
        $toHex = function ($hex) {
            $hex = str_replace('#', '', $hex);

            if (strlen($hex) === 3) {
                $r = hexdec(str_repeat($hex[0], 2));
                $g = hexdec(str_repeat($hex[1], 2));
                $b = hexdec(str_repeat($hex[2], 2));
            } else {
                $r = hexdec(substr($hex, 0, 2));
                $g = hexdec(substr($hex, 2, 2));
                $b = hexdec(substr($hex, 4, 2));
            }
            return "$r $g $b";
        };
    @endphp
    @php
        $headingFontFamily = str_replace('+', ' ', $panelConfiguration['headingFontFamily']);
        $headerFontUrl = 'https://fonts.googleapis.com/css2?family=' . urlencode($headingFontFamily) . ':wght@400;500;600;700&display=swap';
        $designifyFontUrl = 'https://fonts.googleapis.com/css2?family=' . urlencode($fontFamily) . ':ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap';
    @endphp
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    {{-- Web fonts must never block the first paint: text renders in the fallback font and swaps once they arrive. --}}
    <link rel="preload" as="style" href="{{ $headerFontUrl }}">
    <link rel="preload" as="style" href="{{ $designifyFontUrl }}">
    <link rel="stylesheet" data-designify-heading-font href="{{ $headerFontUrl }}" media="print" onload="this.media='all'">
    <link rel="stylesheet" data-designify-font href="{{ $designifyFontUrl }}" media="print" onload="this.media='all'">
    <noscript>
        <link rel="stylesheet" data-designify-heading-font href="{{ $headerFontUrl }}">
        <link rel="stylesheet" href="{{ $designifyFontUrl }}">
    </noscript>
    @php
        $backgroundOverlayColor = $panelConfiguration['backgroundOverlayColor']
            ? $toHex($panelConfiguration['backgroundOverlayColor'])
            : 'var(--color-950)';
        $backgroundOverlayColorEnd = $panelConfiguration['backgroundOverlayStyle'] === 'gradient'
            && $panelConfiguration['backgroundOverlayColorEnd']
                ? $toHex($panelConfiguration['backgroundOverlayColorEnd'])
                : $backgroundOverlayColor;
        $backgroundOverlayOpacity = $panelConfiguration['backgroundOverlay']
            ? $panelConfiguration['backgroundOverlayOpacity'] / 100
            : 0;
    @endphp
    <style>
        :root {
            --background: {{ empty($panelConfiguration['background']) || $panelConfiguration['background'] === 'none' ? 'none' : 'url('.$panelConfiguration['background'].')' }};
            --background-overlay-color: {{ $backgroundOverlayColor }};
            --background-overlay-color-end: {{ $backgroundOverlayColorEnd }};
            --background-overlay-opacity: {{ $backgroundOverlayOpacity }};
            --background-overlay-image: linear-gradient(
                {{ $panelConfiguration['backgroundOverlayDirection'] }},
                rgb({{ $backgroundOverlayColor }} / {{ $backgroundOverlayOpacity }}),
                rgb({{ $backgroundOverlayColorEnd }} / {{ $backgroundOverlayOpacity }})
            );
            --background-size: {{ $panelConfiguration['backgroundSize'] }};
            --background-position: {{ $panelConfiguration['backgroundPosition'] }};
            --background-repeat: {{ $panelConfiguration['backgroundRepeat'] }};
            --background-attachment: {{ $panelConfiguration['backgroundAttachment'] }};
            --background-surface-strength: {{ $panelConfiguration['backgroundSurfaceOpacity'] / 100 }};
            --background-surface-blur: {{ $panelConfiguration['surfaceStyle'] === 'glass' ? $panelConfiguration['surfaceBlur'] : 0 }}px;
            --designify-interface-scale: {{ $panelConfiguration['interfaceScale'] / 100 }};
            --designify-heading-font-weight: {{ $panelConfiguration['headingFontWeight'] }};
            --designify-body-line-height: {{ ['compact' => '1.35', 'normal' => '1.375', 'relaxed' => '1.75'][$panelConfiguration['bodyLineHeight']] }};
            --designify-letter-spacing: {{ ['tight' => '-0.01em', 'normal' => '0.015em', 'wide' => '0.04em'][$panelConfiguration['letterSpacing']] }};
            --radius: {{ $panelConfiguration['radius'] }};
            --font-family: "{{ $fontFamily }}", sans-serif;
            --heading-font-family: "{{ $headingFontFamily }}", sans-serif;
            --color-primary: {{ $toHex($panelConfiguration['colorPrimary']) }};
            --color-success: {{ $toHex($panelConfiguration['colorSuccess']) }};
            --color-danger: {{ $toHex($panelConfiguration['colorDanger']) }};
            --color-secondary: {{ $toHex($panelConfiguration['colorSecondary']) }};
            --color-discord: {{ $toHex($panelConfiguration['colorDiscord']) }};
            --color-50: {{ $toHex($panelConfiguration['color50L']) }};
            --color-100: {{ $toHex($panelConfiguration['color100L']) }};
            --color-200: {{ $toHex($panelConfiguration['color200L']) }};
            --color-300: {{ $toHex($panelConfiguration['color300L']) }};
            --color-400: {{ $toHex($panelConfiguration['color400L']) }};
            --color-500: {{ $toHex($panelConfiguration['color500L']) }};
            --color-600: {{ $toHex($panelConfiguration['color600L']) }};
            --color-700: {{ $toHex($panelConfiguration['color700L']) }};
            --color-800: {{ $toHex($panelConfiguration['color800L']) }};
            --color-900: {{ $toHex($panelConfiguration['color900L']) }};
            --color-950: {{ $toHex($panelConfiguration['color950L']) }};
            --color-muted-text: {{ $toHex($panelConfiguration['colorMutedText']) }};
        }

        .dark {
            --color-50: {{ $toHex($panelConfiguration['color50']) }};
            --color-100: {{ $toHex($panelConfiguration['color100']) }};
            --color-200: {{ $toHex($panelConfiguration['color200']) }};
            --color-300: {{ $toHex($panelConfiguration['color300']) }};
            --color-400: {{ $toHex($panelConfiguration['color400']) }};
            --color-500: {{ $toHex($panelConfiguration['color500']) }};
            --color-600: {{ $toHex($panelConfiguration['color600']) }};
            --color-700: {{ $toHex($panelConfiguration['color700']) }};
            --color-800: {{ $toHex($panelConfiguration['color800']) }};
            --color-900: {{ $toHex($panelConfiguration['color900']) }};
            --color-950: {{ $toHex($panelConfiguration['color950']) }};
        }
    </style>

    <script>
        (function () {
            var storedTheme = localStorage.getItem('theme');
            var defaultTheme = @json($panelConfiguration['defaultTheme']);
            var theme = ['light', 'dark', 'system'].includes(storedTheme) ? storedTheme : defaultTheme;
            var dark = theme === 'dark' || (theme === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
            var root = document.documentElement;
            root.classList.toggle('dark', dark);
            root.toggleAttribute('data-reduced-motion', @json($panelConfiguration['disableAnimations']));
        })();
    </script>

    @yield('assets')

    @include('layouts.scripts')
    
    @viteReactRefresh
    @section('client-assets')
        @vite('resources/scripts/index.tsx')
        @foreach ($frontendPreloads['scripts'] ?? [] as $chunk)
            <link rel="modulepreload" href="{{ asset('build/' . $chunk) }}" />
        @endforeach
        @foreach ($frontendPreloads['styles'] ?? [] as $chunk)
            {{-- Vite loads chunk stylesheets in CORS mode; the hint has to match or it is downloaded twice. --}}
            <link rel="preload" as="style" href="{{ asset('build/' . $chunk) }}" crossorigin />
        @endforeach
    @endsection
    @sectionMissing('initial-page')
        @yield('client-assets')
    @endif
</head>

<body class="bg-gray-950 text-gray-100 {{ $css['body'] ?? '' }}">
    @section('content')
        @yield('above-container')
        @hasSection('initial-page')
            {{-- The browser can paint the native links above this stylesheet while the app loads. --}}
            @yield('initial-page')
            @yield('client-assets')
        @endif
        @yield('container')
        @yield('below-container')
    @show
</body>

<!--
 __
( o>  <( meow~ g.. g.. g.. )
///\
\V_/_
-->

</html>
