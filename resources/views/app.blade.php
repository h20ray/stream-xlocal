<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        <link rel="icon" href="{{ $siteIcon ?? '/favicon.ico' }}" sizes="any">
        <link rel="icon" href="{{ $siteIcon ?? '/favicon.svg' }}" type="image/svg+xml">
        <link id="pwa-apple-touch-icon" rel="apple-touch-icon" href="{{ $pwaIcon ?? '/apple-touch-icon.png' }}">
        <link id="pwa-manifest-link" rel="manifest" href="{{ $pwaManifestUrl ?? '/manifest.json' }}">
        <meta id="pwa-theme-color" name="theme-color" content="{{ $pwaThemeColor ?? \App\Models\Setting::get('pwa_theme_color', '#4f46e5') }}">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta id="pwa-apple-title" name="apple-mobile-web-app-title" content="{{ $pwaTitle ?? $siteTitle ?? config('app.name', 'Stream xLocal') }}">

        <!-- SEO Metadata -->
        <meta name="description" content="{{ $seoDescription ?? 'Listen to live radio stations' }}">
        @if(!empty($seoKeywords))
        <meta name="keywords" content="{{ $seoKeywords }}">
        @endif

        <!-- Open Graph / Facebook -->
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ $seoUrl ?? request()->url() }}">
        <meta property="og:title" content="{{ $seoTitle ?? $siteTitle ?? config('app.name') }}">
        <meta property="og:description" content="{{ $seoDescription ?? 'Listen to live radio stations' }}">
        @if(!empty($seoOgImage))
        <meta property="og:image" content="{{ $seoOgImage }}">
        @endif

        <!-- Twitter -->
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:url" content="{{ $seoUrl ?? request()->url() }}">
        <meta name="twitter:title" content="{{ $seoTitle ?? $siteTitle ?? config('app.name') }}">
        <meta name="twitter:description" content="{{ $seoDescription ?? 'Listen to live radio stations' }}">
        @if(!empty($seoOgImage))
        <meta name="twitter:image" content="{{ $seoOgImage }}">
        @endif

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])

        {{-- Dynamically shared theme variables to prevent hydration flash --}}
        <style id="dynamic-theme-vars">
            {!! App\Services\ThemeService::getThemeCss($theme ?? 'xlocal', $baseColor ?? 'xlocal', $radius ?? '0.5') !!}
        </style>

        <x-inertia::head>
            <title>{{ $seoTitle ?? $siteTitle ?? config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        {{-- PWA Smart Splash Screen (only visible in standalone/PWA mode) --}}
        <style>
            #pwa-splash {
                display: none !important;
            }
            @media (display-mode: standalone) {
                #pwa-splash {
                    display: flex !important;
                }
            }
        </style>
        <div id="pwa-splash" class="fixed inset-0 z-50 flex flex-col items-center justify-center transition-opacity duration-300" style="background-color: {{ $pwaBackgroundColor ?? '#0f172a' }};">
            <div class="relative flex flex-col items-center gap-6">
                <!-- Center Logo -->
                @if(!empty($pwaIcon))
                    <img src="{{ $pwaIcon }}" class="h-20 w-20 animate-pulse rounded-2xl object-cover shadow-xl border border-white/10" alt="Logo" />
                @else
                    <!-- Fallback branding logo -->
                    <svg class="h-20 w-20 animate-pulse" xmlns="http://www.w3.org/2000/svg" viewBox="8320 12680 4340 4340" style="fill: #4f46e5;">
                        <path d="M9584.73 12786.59h-855.06l1338.61 1981.38v11.8l-1474.24 2134.7h896.34l996.58-1533.21h23.59l1014.28 1533.21h866.86zm1633.46 1627.56 1043.76-1627.56h-843.26l-625.08 1020.18z" />
                    </svg>
                @endif
            </div>
        </div>

        <x-inertia::app />
    </body>
</html>
