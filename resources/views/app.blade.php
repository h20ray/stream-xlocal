<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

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
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="{{ $pwaManifestUrl ?? '/manifest.json' }}">
        <meta name="theme-color" content="{{ $pwaThemeColor ?? \App\Models\Setting::get('pwa_theme_color', '#4f46e5') }}">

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
        <x-inertia::app />
    </body>
</html>
