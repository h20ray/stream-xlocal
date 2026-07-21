<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('offline.title') }} | {{ \App\Models\Setting::get('site_title', config('app.name', 'Stream xLocal')) }}</title>
    
    {{-- Dynamically shared theme variables --}}
    <style id="dynamic-theme-vars">
        {!! App\Services\ThemeService::getThemeCss(\App\Models\Setting::get('theme'), \App\Models\Setting::get('base_color'), \App\Models\Setting::get('radius')) !!}
    </style>

    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
            background-color: hsl(var(--background));
            color: hsl(var(--foreground));
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            text-align: center;
            box-sizing: border-box;
            padding: 20px;
        }

        .offline-container {
            max-width: 480px;
            width: 100%;
            background-color: hsl(var(--card));
            border-radius: var(--radius);
            padding: 40px 30px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            border: 1px solid hsl(var(--border));
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .icon-wrapper {
            position: relative;
            margin-bottom: 24px;
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .logo-icon {
            width: 64px;
            height: 64px;
            stroke: hsl(var(--primary));
            animation: pulse 2s infinite ease-in-out;
        }

        .warning-badge {
            position: absolute;
            bottom: 0;
            right: 0;
            background-color: #ec4899; /* Pink warning badge */
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            font-size: 14px;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid hsl(var(--card));
        }

        h1 {
            font-size: 24px;
            font-weight: 700;
            margin: 0 0 12px 0;
            letter-spacing: -0.025em;
        }

        p {
            font-size: 15px;
            color: hsl(var(--muted-foreground));
            margin: 0 0 30px 0;
            line-height: 1.6;
        }

        .retry-button {
            background-color: hsl(var(--primary));
            color: hsl(var(--primary-foreground));
            border: none;
            padding: 12px 28px;
            font-size: 15px;
            font-weight: 600;
            border-radius: var(--radius);
            cursor: pointer;
            transition: opacity 0.2s ease, transform 0.1s ease;
            outline: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .retry-button:hover {
            opacity: 0.9;
        }

        .retry-button:active {
            transform: scale(0.98);
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
                opacity: 1;
            }
            50% {
                transform: scale(1.05);
                opacity: 0.8;
            }
        }
    </style>
</head>
<body>
    <div class="offline-container">
        <div class="icon-wrapper">
            <!-- Customized Sound Wave Icon (SVG) -->
            <svg class="logo-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" fill="none" stroke-width="28" stroke-linecap="round">
                <line x1="156" y1="200" x2="156" y2="312" />
                <line x1="206" y1="140" x2="206" y2="372" />
                <line x1="256" y1="80" x2="256" y2="432" />
                <line x1="306" y1="140" x2="306" y2="372" />
                <line x1="356" y1="200" x2="356" y2="312" />
                <circle cx="256" cy="256" r="220" stroke="hsl(var(--primary))" stroke-width="16" stroke-dasharray="24 16" opacity="0.4"/>
            </svg>
            <div class="warning-badge">!</div>
        </div>
        
        <h1>{{ __('offline.title') }}</h1>
        <p>{{ __('offline.description') }}</p>
        
        <button class="retry-button" onclick="window.location.reload();">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/>
            </svg>
            {{ __('offline.retry') }}
        </button>
    </div>
</body>
</html>
