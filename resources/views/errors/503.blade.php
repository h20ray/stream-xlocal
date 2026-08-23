<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Down for Maintenance') }} | {{ config('app.name', 'Stream xLocal') }}</title>

    {{-- During maintenance the Inertia SPA shell is never booted, so this is a
         standalone page. It loads app.css (shared design tokens) plus a dedicated
         maintenance.ts entry that mounts the Hyperspeed animation directly. --}}
    @vite(['resources/css/app.css', 'resources/js/maintenance.ts'])

    <style>
        html,
        body {
            margin: 0;
            padding: 0;
            height: 100%;
            background-color: #000;
            color: #fff;
        }
    </style>
</head>
<body class="font-sans antialiased">
    <div id="maintenance" data-title="{{ config('app.name', 'Stream xLocal') }}"></div>
</body>
</html>
