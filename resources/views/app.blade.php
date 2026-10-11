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

        <link rel="icon" href="{{ $siteIcon ?? '/favicon.svg' }}" type="image/svg+xml">
        <link rel="icon" href="/favicon.ico" sizes="48x48">
        <link id="pwa-apple-touch-icon" rel="apple-touch-icon" href="{{ $pwaIcon ?? '/apple-touch-icon.png' }}">
        <link id="pwa-manifest-link" rel="manifest" href="{{ $pwaManifestUrl ?? '/manifest.json' }}">
        <meta id="pwa-theme-color" name="theme-color" content="{{ $pwaThemeColor ?? \App\Models\Setting::get('pwa_theme_color', '#4f46e5') }}">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta id="pwa-apple-title" name="apple-mobile-web-app-title" content="{{ $pwaTitle ?? $siteTitle ?? config('app.name', 'Stream xLocal') }}">

        @php
            $gscCode = \App\Models\Setting::get('google_search_console_verification', config('services.google.site_verification'));
        @endphp
        @if(!empty($gscCode))
        <meta name="google-site-verification" content="{{ $gscCode }}">
        @endif
        <link rel="canonical" href="{{ $seoCanonical ?? $seoUrl ?? request()->url() }}">
        <meta name="robots" content="{{ $seoRobots ?? 'index, follow' }}">

        <!-- SEO Metadata -->
        <meta name="description" content="{{ $seoDescription ?? 'Dengarkan siaran live streaming radio favorit dari seluruh kota di Indonesia secara gratis di xLocal.' }}">
        @if(!empty($seoKeywords))
        <meta name="keywords" content="{{ $seoKeywords }}">
        @endif

        <!-- Open Graph / Facebook -->
        <meta property="og:type" content="{{ $seoOgType ?? 'website' }}">
        <meta property="og:site_name" content="{{ $siteTitle ?? 'xLocal' }}">
        <meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}">
        <meta property="og:url" content="{{ $seoCanonical ?? $seoUrl ?? request()->url() }}">
        <meta property="og:title" content="{{ $seoTitle ?? $siteTitle ?? config('app.name') }}">
        <meta property="og:description" content="{{ $seoDescription ?? 'Dengarkan siaran live streaming radio favorit dari seluruh kota di Indonesia secara gratis di xLocal.' }}">
        @if(!empty($seoOgImage))
        <meta property="og:image" content="{{ $seoOgImage }}">
        @endif

        <!-- Twitter -->
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:url" content="{{ $seoCanonical ?? $seoUrl ?? request()->url() }}">
        <meta name="twitter:title" content="{{ $seoTitle ?? $siteTitle ?? config('app.name') }}">
        <meta name="twitter:description" content="{{ $seoDescription ?? 'Dengarkan siaran live streaming radio favorit dari seluruh kota di Indonesia secara gratis di xLocal.' }}">
        @if(!empty($seoOgImage))
        <meta name="twitter:image" content="{{ $seoOgImage }}">
        @endif

        @if(!empty($seoJsonLd))
        <script type="application/ld+json">
            {!! json_encode($seoJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
        </script>
        @endif

        @fonts

        @php
            // Third-party analytics is only injected after an explicit cookie-consent
            // decision (see CookieConsent.vue). The cookie is intentionally not encrypted.
            $consent = $_COOKIE['cookie_consent'] ?? null;
            $analyticsProvider = \App\Models\Setting::get('analytics_provider', 'none');
        @endphp
        @if($consent === 'granted' && $analyticsProvider === 'plausible' && !empty(\App\Models\Setting::get('analytics_domain')))
            <script defer data-domain="{{ \App\Models\Setting::get('analytics_domain') }}" src="https://plausible.io/js/script.js"></script>
        @elseif($consent === 'granted' && $analyticsProvider === 'ga4' && !empty(\App\Models\Setting::get('analytics_id')))
            <script async src="https://www.googletagmanager.com/gtag/js?id={{ \App\Models\Setting::get('analytics_id') }}"></script>
            <script>
                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                gtag('js', new Date());
                gtag('config', '{{ \App\Models\Setting::get('analytics_id') }}');
            </script>
        @endif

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
                    <svg class="h-20 w-20 animate-pulse text-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 19843.74 19843.74" fill="currentColor">
                        <path d="M8226.84 307.26h3390.07c1269.5 51.24 2525.08 233.29 3766.74 546.17 1889.66 533.63 3101.27 1745.27 3634.91 3634.91 146.68 519.96 259.68 1047.31 339 1582.03 89.54 732.14 158.58 1460.41 207.17 2184.72v3390.07c-48.59 724.3-117.63 1452.57-207.17 2184.71-125.58 1004.74-414.34 1958.97-866.35 2862.72-615.78 1052.11-1480.62 1783.04-2594.4 2192.79-176.02 64.72-5431.33-4424.63-5824.28-4754.17l5800.8-5970.29c-2251.69 392.57-4499.19 819.45-6742.47 1280.69-849.75 940.52-1703.56 1875.96-2561.39 2806.23-647.17-640.92-1300.09-1274.97-1958.7-1902.22-1446.49 247.86-2890.42 517.79-4331.76 809.86V8255.09c48.57-724.31 117.63-1452.58 207.17-2184.72 125.56-1004.74 414.35-1958.97 866.34-2862.72 707.32-1208.48 1743.17-1993.21 3107.57-2354.22 519.96-146.68 1047.31-259.68 1582.03-339 732.14-89.53 1460.41-158.6 2184.72-207.17M5891.45 17747.29c681.56 574.61 1347.03 1171.04 1996.38 1789.2-1098.46-18.81-2178.28-169.47-3239.41-452.01 422.07-440.83 836.41-886.55 1243.03-1337.19M542.68 14055.87a85551 85551 0 0 1 1845.69 1582.04c-339.34 353.13-678.34 704.72-1017.01 1054.68-450.09-822.96-726.32-1701.89-828.68-2636.72q-37.665-75.315 0 0" />
                    </svg>
                @endif
            </div>
        </div>

        <noscript>
            <div style="padding: 24px; text-align: center; font-family: system-ui, -apple-system, sans-serif; background: #0f172a; color: #f8fafc;">
                <h1 style="font-size: 28px; font-weight: 700; margin-bottom: 8px;">xLocal - Radio Streaming Indonesia</h1>
                <p style="font-size: 16px; color: #94a3b8; max-width: 640px; margin: 0 auto 16px;">
                    Dengarkan siaran langsung ribuan radio streaming di seluruh Indonesia secara gratis dengan audio jernih.
                </p>
                <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin-bottom: 16px; font-size: 14px;">
                    <a href="/discover" style="color: #38bdf8; text-decoration: underline;">Jelajahi Stasiun</a> &bull;
                    <a href="/stations" style="color: #38bdf8; text-decoration: underline;">Direktori Radio</a> &bull;
                    <a href="/city/jakarta" style="color: #38bdf8; text-decoration: underline;">Jakarta</a> &bull;
                    <a href="/city/bandung" style="color: #38bdf8; text-decoration: underline;">Bandung</a> &bull;
                    <a href="/city/surabaya" style="color: #38bdf8; text-decoration: underline;">Surabaya</a> &bull;
                    <a href="/genre/pop" style="color: #38bdf8; text-decoration: underline;">Pop</a> &bull;
                    <a href="/genre/dangdut" style="color: #38bdf8; text-decoration: underline;">Dangdut</a>
                </div>
                <p style="font-size: 13px; color: #64748b;">
                    <a href="/privacy" style="color: #94a3b8; text-decoration: underline;">Privacy Policy</a> &bull;
                    <a href="/terms" style="color: #94a3b8; text-decoration: underline;">Terms of Service</a>
                </p>
            </div>
        </noscript>

        <x-inertia::app />
    </body>
</html>
