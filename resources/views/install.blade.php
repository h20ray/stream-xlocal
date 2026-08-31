<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Wizard - stream-xlocal</title>
    
    <!-- App CSS loaded without Vite's HMR WebSocket client.
         The @@vite() directive injects an HMR client that auto-reloads the page when the dev
         server appears unresponsive (e.g. during migrate:fresh), aborting the install request.
         We load CSS directly instead. -->
    @php
        $hotFile = public_path('hot');
        $manifestPath = public_path('build/manifest.json');
        $appCssUrl = null;

        if (file_exists($hotFile)) {
            // Dev mode: Vite dev server is running. Read its base URL from the hot file.
            $devServerUrl = rtrim(file_get_contents($hotFile), '/');
            $appCssUrl = $devServerUrl . '/resources/css/app.css';
        } elseif (file_exists($manifestPath)) {
            // Production build: look up the hashed filename in the manifest.
            $manifest = json_decode(file_get_contents($manifestPath), true);
            $entry = $manifest['resources/css/app.css'] ?? null;
            if ($entry && isset($entry['file'])) {
                $appCssUrl = asset('build/' . $entry['file']);
            }
        }
    @endphp
    @if($appCssUrl)
        <link rel="stylesheet" href="{{ $appCssUrl }}" onerror="loadTailwindFallback()">
        <script>
            function loadTailwindFallback() {
                console.warn("Local stylesheet failed to load. Falling back to Tailwind CDN.");
                const script = document.createElement('script');
                script.src = "https://cdn.tailwindcss.com";
                document.head.appendChild(script);
            }
        </script>
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <!-- Google Fonts: Instrument Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script>
        // Initialize theme
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    <style>
        :root {
            --background: hsl(0 0% 100%);
            --foreground: hsl(0 0% 3.9%);
            --card: hsl(0 0% 100%);
            --card-foreground: hsl(0 0% 3.9%);
            --primary: hsl(0 0% 9%);
            --primary-foreground: hsl(0 0% 98%);
            --secondary: hsl(0 0% 96.1%);
            --secondary-foreground: hsl(0 0% 9%);
            --muted: hsl(0 0% 96.1%);
            --muted-foreground: hsl(0 0% 45.1%);
            --border: hsl(0 0% 89.8%);
            --input: hsl(0 0% 89.8%);
            --ring: hsl(0 0% 3.9%);
            --accent: hsl(0 0% 96.1%);
            --accent-foreground: hsl(0 0% 9%);
        }

        .dark {
            --background: hsl(0 0% 3.9%);
            --foreground: hsl(0 0% 98%);
            --card: hsl(0 0% 3.9%);
            --card-foreground: hsl(0 0% 98%);
            --primary: hsl(0 0% 98%);
            --primary-foreground: hsl(0 0% 9%);
            --secondary: hsl(0 0% 14.9%);
            --secondary-foreground: hsl(0 0% 98%);
            --muted: hsl(0 0% 14.9%);
            --muted-foreground: hsl(0 0% 63.9%);
            --border: hsl(0 0% 14.9%);
            --input: hsl(0 0% 14.9%);
            --ring: hsl(0 0% 83.1%);
            --accent: hsl(0 0% 14.9%);
            --accent-foreground: hsl(0 0% 98%);
        }

        body {
            background-color: var(--background);
            color: var(--foreground);
        }

        /* Fallback Shadcn utility mappings for CDN fallback */
        .bg-background { background-color: var(--background) !important; }
        .text-foreground { color: var(--foreground) !important; }
        .bg-card { background-color: var(--card) !important; }
        .text-card-foreground { color: var(--card-foreground) !important; }
        .bg-primary { background-color: var(--primary) !important; }
        .text-primary-foreground { color: var(--primary-foreground) !important; }
        .bg-secondary { background-color: var(--secondary) !important; }
        .text-secondary-foreground { color: var(--secondary-foreground) !important; }
        .bg-muted { background-color: var(--muted) !important; }
        .text-muted-foreground { color: var(--muted-foreground) !important; }
        .border-border { border-color: var(--border) !important; }
        .border-input { border-color: var(--input) !important; }
        .bg-accent { background-color: var(--accent) !important; }
        .text-accent-foreground { color: var(--accent-foreground) !important; }
    </style>
</head>
<body class="h-full font-sans antialiased bg-background text-foreground selection:bg-neutral-200 dark:selection:bg-neutral-800">

    <!-- Auth Simple Layout Wrapper -->
    <div class="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10">

        <!-- Inner Layout Container -->
        <div class="w-full max-w-2xl flex flex-col gap-6">
            
            <!-- Page Header Logo & Title block -->
            <div class="flex flex-col items-center gap-4 text-center">
                <svg class="h-10 w-10 text-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 19843.74 19843.74" fill="currentColor">
                    <path d="M8226.84 307.26h3390.07c1269.5 51.24 2525.08 233.29 3766.74 546.17 1889.66 533.63 3101.27 1745.27 3634.91 3634.91 146.68 519.96 259.68 1047.31 339 1582.03 89.54 732.14 158.58 1460.41 207.17 2184.72v3390.07c-48.59 724.3-117.63 1452.57-207.17 2184.71-125.58 1004.74-414.34 1958.97-866.35 2862.72-615.78 1052.11-1480.62 1783.04-2594.4 2192.79-176.02 64.72-5431.33-4424.63-5824.28-4754.17l5800.8-5970.29c-2251.69 392.57-4499.19 819.45-6742.47 1280.69-849.75 940.52-1703.56 1875.96-2561.39 2806.23-647.17-640.92-1300.09-1274.97-1958.7-1902.22-1446.49 247.86-2890.42 517.79-4331.76 809.86V8255.09c48.57-724.31 117.63-1452.58 207.17-2184.72 125.56-1004.74 414.35-1958.97 866.34-2862.72 707.32-1208.48 1743.17-1993.21 3107.57-2354.22 519.96-146.68 1047.31-259.68 1582.03-339 732.14-89.53 1460.41-158.6 2184.72-207.17M5891.45 17747.29c681.56 574.61 1347.03 1171.04 1996.38 1789.2-1098.46-18.81-2178.28-169.47-3239.41-452.01 422.07-440.83 836.41-886.55 1243.03-1337.19M542.68 14055.87a85551 85551 0 0 1 1845.69 1582.04c-339.34 353.13-678.34 704.72-1017.01 1054.68-450.09-822.96-726.32-1701.89-828.68-2636.72q-37.665-75.315 0 0" />
                </svg>
                <div class="grid gap-1">
                    <h1 class="text-xl font-medium tracking-tight">stream-xlocal</h1>
                    <p class="text-sm text-muted-foreground">Setup Wizard</p>
                </div>
            </div>

            <!-- Card Container -->
            <div class="w-full bg-card text-card-foreground border border-border rounded-xl shadow-xs overflow-hidden transition-all duration-300">
            
            <!-- Progress Stepper -->
            <div class="px-6 py-4 border-b border-border bg-muted/50 flex items-center justify-between gap-4 select-none">
                <div class="flex items-center gap-2">
                    <span id="step-badge-1" class="h-6 w-6 rounded-full bg-primary text-primary-foreground text-xs font-semibold flex items-center justify-center transition-all duration-300 shadow-md">1</span>
                    <span id="step-text-1" class="text-sm font-semibold text-foreground">Requirements</span>
                </div>
                <div class="h-px border-t border-border flex-grow"></div>
                <div class="flex items-center gap-2">
                    <span id="step-badge-2" class="h-6 w-6 rounded-full bg-muted text-muted-foreground text-xs font-semibold flex items-center justify-center transition-all duration-300">2</span>
                    <span id="step-text-2" class="text-sm font-medium text-muted-foreground">Database</span>
                </div>
                <div class="h-px border-t border-border flex-grow"></div>
                <div class="flex items-center gap-2">
                    <span id="step-badge-3" class="h-6 w-6 rounded-full bg-muted text-muted-foreground text-xs font-semibold flex items-center justify-center transition-all duration-300">3</span>
                    <span id="step-text-3" class="text-sm font-medium text-muted-foreground">Account</span>
                </div>
                <div class="h-px border-t border-border flex-grow"></div>
                <div class="flex items-center gap-2">
                    <span id="step-badge-4" class="h-6 w-6 rounded-full bg-muted text-muted-foreground text-xs font-semibold flex items-center justify-center transition-all duration-300">4</span>
                    <span id="step-text-4" class="text-sm font-medium text-muted-foreground">Finish</span>
                </div>
            </div>

            <!-- Wizard Steps Forms -->
            <form id="install-form" onsubmit="event.preventDefault();" class="p-6 flex flex-col gap-6">
                @csrf

                <!-- STEP 1: Requirements Check -->
                <div id="step-content-1" class="flex flex-col gap-6">
                    <div class="grid gap-1.5">
                        <h2 class="text-xl font-semibold tracking-tight text-foreground">System Compatibility</h2>
                        <p class="text-sm text-muted-foreground">Verifying PHP configuration and directory permissions before starting the installation.</p>
                    </div>

                    <div class="grid gap-6">
                        <div class="rounded-xl border border-border bg-card text-card-foreground shadow-xs overflow-hidden">
                            <div class="bg-muted/50 px-6 py-2 text-[10px] font-semibold tracking-wider text-muted-foreground border-b border-border">
                                PHP CONFIGURATION
                            </div>
                            <div class="divide-y divide-border">
                                @foreach($requirements as $name => $passed)
                                    <div class="px-6 py-3 flex items-center justify-between text-sm">
                                        <span class="text-foreground font-medium">{{ $name }}</span>
                                        @if($passed)
                                            <span class="inline-flex items-center text-emerald-600 dark:text-emerald-500 font-medium">
                                                <svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                                                Passed
                                            </span>
                                        @else
                                            <span class="inline-flex items-center text-rose-600 dark:text-rose-500 font-medium">
                                                <svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                Failed
                                            </span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="rounded-xl border border-border bg-card text-card-foreground shadow-xs overflow-hidden">
                            <div class="bg-muted/50 px-6 py-2 text-[10px] font-semibold tracking-wider text-muted-foreground border-b border-border">
                                DIRECTORY PERMISSIONS
                            </div>
                            <div class="divide-y divide-border">
                                @foreach($permissions as $name => $passed)
                                    <div class="px-6 py-3 flex items-center justify-between text-sm">
                                        <span class="text-foreground font-medium">{{ $name }}</span>
                                        @if($passed)
                                            <span class="inline-flex items-center text-emerald-600 dark:text-emerald-500 font-medium">
                                                <svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                                                Writable
                                            </span>
                                        @else
                                            <span class="inline-flex items-center text-rose-600 dark:text-rose-500 font-medium">
                                                <svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                Not Writable
                                            </span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-6 border-t border-border">
                        @if($allPassed)
                            <button type="button" onclick="goToStep(2)" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 bg-primary text-primary-foreground hover:bg-primary/90 h-10 px-4 py-2 shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                                Continue Setup
                            </button>
                        @else
                            <button type="button" onclick="window.location.reload()" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium bg-destructive text-destructive-foreground hover:bg-destructive/90 h-10 px-4 py-2 shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-destructive">
                                Recheck Requirements
                            </button>
                        @endif
                    </div>
                </div>

                <!-- STEP 2: Database Settings -->
                <div id="step-content-2" class="hidden flex flex-col gap-6">
                    <div class="grid gap-1.5">
                        <h2 class="text-xl font-semibold tracking-tight text-foreground">Database Settings</h2>
                        <p class="text-sm text-muted-foreground">Configure connection settings to map database resources.</p>
                    </div>

                    <div class="grid gap-4">
                        <!-- Connection Type -->
                        <div class="grid gap-2">
                            <label class="text-sm font-medium tracking-tight text-foreground" for="db_connection">Database Driver</label>
                            <select id="db_connection" name="db_connection" onchange="toggleDatabaseFields()" class="flex h-10 w-full items-center justify-between rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                                <option class="bg-background text-foreground" value="mysql">MySQL / MariaDB</option>
                                <option class="bg-background text-foreground" value="sqlite">SQLite</option>
                            </select>
                        </div>

                        <!-- MySQL Fields -->
                        <div id="mysql-fields-container" class="grid grid-cols-2 gap-4">
                            <div class="grid gap-2">
                                <label class="text-sm font-medium tracking-tight text-foreground" for="db_host">Host</label>
                                <input type="text" id="db_host" name="db_host" value="127.0.0.1" placeholder="127.0.0.1" class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                            </div>
                            <div class="grid gap-2">
                                <label class="text-sm font-medium tracking-tight text-foreground" for="db_port">Port</label>
                                <input type="text" id="db_port" name="db_port" value="3306" placeholder="3306" class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                            </div>
                            <div class="grid gap-2">
                                <label class="text-sm font-medium tracking-tight text-foreground" for="db_username">Username</label>
                                <input type="text" id="db_username" name="db_username" placeholder="Database User" class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                            </div>
                            <div class="grid gap-2">
                                <label class="text-sm font-medium tracking-tight text-foreground" for="db_password">Password</label>
                                <input type="password" id="db_password" name="db_password" placeholder="Database Password" class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                            </div>
                        </div>

                        <!-- Database Name / File Path -->
                        <div class="grid gap-2">
                            <label class="text-sm font-medium tracking-tight text-foreground" id="db_database_label" for="db_database">Database Name</label>
                            <input type="text" id="db_database" name="db_database" placeholder="e.g. stream_xlocal" class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                        </div>

                        <!-- Test Connection Result Alert -->
                        <div id="db-alert" class="hidden p-4 rounded-lg border border-border bg-muted/50 text-sm flex items-start gap-3 transition-all">
                            <span id="db-alert-icon" class="mt-0.5 flex-shrink-0"></span>
                            <span id="db-alert-text"></span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-4 pt-6 border-t border-border">
                        <button type="button" onclick="goToStep(1)" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] border bg-background shadow-xs hover:bg-accent hover:text-accent-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-9 px-4 py-2">
                            Back
                        </button>
                        <div class="flex items-center gap-3">
                            <button type="button" id="btn-test-db" onclick="testDatabase()" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] border bg-background shadow-xs hover:bg-accent hover:text-accent-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-9 px-4 py-2">
                                <span id="spinner-test-db" class="hidden border-2 border-zinc-300 border-t-zinc-900 h-4 w-4 rounded-full animate-spin"></span>
                                <span>Test Connection</span>
                            </button>
                            <button type="button" onclick="validateStep2()" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] bg-primary text-primary-foreground hover:bg-primary/90 h-9 px-4 py-2">
                                Continue
                            </button>
                        </div>
                    </div>
                </div>

                <!-- STEP 3: Admin Account & Setup -->
                <div id="step-content-3" class="hidden flex flex-col gap-6">
                    <div class="grid gap-1.5">
                        <h2 class="text-xl font-semibold tracking-tight text-foreground">System & Admin Settings</h2>
                        <p class="text-sm text-muted-foreground">Configure application metadata and administrator credentials.</p>
                    </div>

                    <div class="grid gap-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="grid gap-2">
                                <label class="text-sm font-medium tracking-tight text-foreground" for="app_name">App Name</label>
                                <input type="text" id="app_name" name="app_name" value="xLocal" placeholder="App Name" class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                            </div>
                            <div class="grid gap-2">
                                <label class="text-sm font-medium tracking-tight text-foreground" for="app_url">App URL</label>
                                <input type="text" id="app_url" name="app_url" value="{{ url('/') }}" placeholder="https://example.com" class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                            </div>
                        </div>

                        <div class="h-px border-t border-border my-2"></div>

                        <div class="grid gap-2">
                            <label class="text-sm font-medium tracking-tight text-foreground" for="admin_name">SuperAdmin Name</label>
                            <input type="text" id="admin_name" name="admin_name" placeholder="Administrator Full Name" class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                        </div>

                        <div class="grid gap-2">
                            <label class="text-sm font-medium tracking-tight text-foreground" for="admin_email">SuperAdmin Email</label>
                            <input type="email" id="admin_email" name="admin_email" placeholder="admin@example.com" class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="grid gap-2">
                                <label class="text-sm font-medium tracking-tight text-foreground" for="admin_password">Password</label>
                                <input type="password" id="admin_password" name="admin_password" placeholder="Min. 8 characters" class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                            </div>
                            <div class="grid gap-2">
                                <label class="text-sm font-medium tracking-tight text-foreground" for="admin_password_confirmation">Confirm Password</label>
                                <input type="password" id="admin_password_confirmation" name="admin_password_confirmation" placeholder="Confirm password" class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                            </div>
                        </div>

                        <!-- Form Error Alert -->
                        <div id="admin-alert" class="hidden p-4 bg-destructive/10 border border-destructive/20 text-destructive rounded-lg text-sm flex items-start gap-3 transition-all">
                            <svg class="h-4 w-4 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            <span id="admin-alert-text"></span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-4 pt-6 border-t border-border">
                        <button type="button" onclick="goToStep(2)" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] border bg-background shadow-xs hover:bg-accent hover:text-accent-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-9 px-4 py-2">
                            Back
                        </button>
                        <button type="button" onclick="runInstallation()" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] bg-primary text-primary-foreground hover:bg-primary/90 h-9 px-4 py-2">
                            Run Installation
                        </button>
                    </div>
                </div>

                <!-- STEP 4: Installation Progress -->
                <div id="step-content-4" class="hidden flex flex-col gap-6">
                    <div class="text-center grid gap-1.5">
                        <h2 class="text-xl font-semibold tracking-tight text-foreground" id="status-title">Installing stream-xlocal</h2>
                        <p class="text-sm text-muted-foreground" id="status-desc">Setting up environment, creating tables, and seeding databases. Please do not close this window.</p>
                    </div>

                    <!-- Progress Loader -->
                    <div class="grid gap-2">
                        <div class="w-full bg-muted h-2 rounded-full overflow-hidden">
                            <div id="progress-bar" class="bg-primary h-full w-1/12 rounded-full transition-all duration-500 ease-out animate-pulse"></div>
                        </div>
                        <div class="flex items-center justify-between text-xs text-muted-foreground">
                            <span id="progress-status">Writing environment settings...</span>
                            <span id="progress-percent">10%</span>
                        </div>
                    </div>

                    <!-- Console logs simulated area -->
                    <div class="bg-zinc-900 dark:bg-zinc-950 rounded-lg p-4 border border-zinc-800 font-mono text-[11px] text-zinc-400 flex flex-col gap-1 h-36 overflow-y-auto" id="console-logs">
                        <div class="text-zinc-500">> Initiating deployment script...</div>
                        <div class="text-emerald-500">> Requirements verification: Completed.</div>
                    </div>

                    <!-- Error actions (Hidden by default, shown only when installation fails) -->
                    <div id="error-actions" class="hidden flex items-center justify-end gap-3 pt-6 border-t border-border w-full">
                        <button type="button" onclick="goToStep(2)" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] border bg-background shadow-xs hover:bg-accent hover:text-accent-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-9 px-4 py-2">
                            Back to Database Settings
                        </button>
                        <button type="button" onclick="goToStep(3)" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] border bg-background shadow-xs hover:bg-accent hover:text-accent-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-9 px-4 py-2">
                            Back to Account Settings
                        </button>
                    </div>
                </div>

                <!-- STEP 5: Success Panel -->
                <div id="step-content-5" class="hidden flex flex-col gap-6 text-center items-center">
                    <div class="flex justify-center pt-2">
                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-950/30 text-emerald-600 dark:text-emerald-400 size-12 shadow-xs">
                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                    </div>

                    <div class="grid gap-1.5">
                        <h2 class="text-2xl font-bold tracking-tight text-foreground">System Installed Successfully!</h2>
                        <p class="text-sm text-muted-foreground max-w-md mx-auto">Your stream-xlocal dashboard has been set up correctly and is ready for use.</p>
                    </div>

                    <div class="w-full max-w-md bg-muted/50 border border-border p-4 rounded-lg text-sm text-left flex flex-col gap-3 shadow-xs">
                        <div class="font-medium text-foreground border-b border-border pb-1.5">Setup details:</div>
                        <div class="flex flex-col gap-2">
                            <div class="flex items-center justify-between text-muted-foreground">
                                <span>App URL:</span>
                                <span class="font-mono text-xs text-foreground" id="summary-url"></span>
                            </div>
                            <div class="flex items-center justify-between text-muted-foreground">
                                <span>Admin User:</span>
                                <span class="font-mono text-xs text-foreground" id="summary-email"></span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 w-full border-t border-border">
                        <a href="{{ url('/') }}" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] bg-primary text-primary-foreground hover:bg-primary/90 h-9 px-4 py-2 w-full">
                            Go to App Dashboard
                        </a>
                    </div>
                </div>

            </form>
        </div>

        <!-- Page Footer link -->
        <div class="text-center text-xs text-muted-foreground">
            Powered by Laravel 13 & Tailwind CSS v4. &copy; {{ date('Y') }} xLocal.
        </div>
    </div>
</div>

    <!-- Wizard Javascript Logic -->
    <script>
        let currentStep = 1;

        function toggleDatabaseFields() {
            const connection = document.getElementById('db_connection').value;
            const mysqlFields = document.getElementById('mysql-fields-container');
            const databaseLabel = document.getElementById('db_database_label');
            const databaseInput = document.getElementById('db_database');

            if (connection === 'sqlite') {
                mysqlFields.classList.add('hidden');
                databaseLabel.innerText = "SQLite File Path";
                databaseInput.placeholder = "e.g. database/database.sqlite";
                if (!databaseInput.value) {
                    databaseInput.value = "database/database.sqlite";
                }
            } else {
                mysqlFields.classList.remove('hidden');
                databaseLabel.innerText = "Database Name";
                databaseInput.placeholder = "e.g. stream_xlocal";
                if (databaseInput.value === "database/database.sqlite") {
                    databaseInput.value = "";
                }
            }
        }

        function goToStep(step) {
            // Hide all steps
            for (let i = 1; i <= 5; i++) {
                const el = document.getElementById(`step-content-${i}`);
                if (el) el.classList.add('hidden');
            }

            // Show active step
            document.getElementById(`step-content-${step}`).classList.remove('hidden');
            currentStep = step;

            // Update Stepper UI (only for steps 1-4)
            if (step <= 4) {
                for (let i = 1; i <= 4; i++) {
                    const badge = document.getElementById(`step-badge-${i}`);
                    const text = document.getElementById(`step-text-${i}`);
                    
                    if (i < step) {
                        // Completed steps
                        badge.innerHTML = `<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>`;
                        badge.className = "h-6 w-6 rounded-full bg-emerald-600 dark:bg-emerald-500 text-white text-xs font-semibold flex items-center justify-center transition-all duration-300 shadow-sm";
                        text.className = "text-sm font-medium text-emerald-600 dark:text-emerald-500";
                    } else if (i === step) {
                        // Active step
                        badge.innerHTML = i;
                        badge.className = "h-6 w-6 rounded-full bg-primary text-primary-foreground text-xs font-semibold flex items-center justify-center transition-all duration-300 shadow-md ring-2 ring-offset-2 ring-ring ring-offset-background";
                        text.className = "text-sm font-semibold text-foreground";
                    } else {
                        // Pending steps
                        badge.innerHTML = i;
                        badge.className = "h-6 w-6 rounded-full bg-muted text-muted-foreground text-xs font-semibold flex items-center justify-center transition-all duration-300";
                        text.className = "text-sm font-medium text-muted-foreground";
                    }
                }
            }
        }

        function validateStep2() {
            const dbDatabase = document.getElementById('db_database').value.trim();
            const connection = document.getElementById('db_connection').value;
            
            if (!dbDatabase) {
                showDbAlert(false, "Please input database details.");
                return;
            }

            if (connection === 'mysql') {
                const dbHost = document.getElementById('db_host').value.trim();
                const dbPort = document.getElementById('db_port').value.trim();
                const dbUsername = document.getElementById('db_username').value.trim();
                if (!dbHost || !dbPort || !dbUsername) {
                    showDbAlert(false, "Please configure host, port, and username for MySQL.");
                    return;
                }
            }

            goToStep(3);
        }

        function showDbAlert(success, message) {
            const alert = document.getElementById('db-alert');
            const alertText = document.getElementById('db-alert-text');
            const alertIcon = document.getElementById('db-alert-icon');

            alert.classList.remove('hidden');
            alertText.innerText = message;

            if (success) {
                alert.className = "p-4 bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 dark:text-emerald-400 rounded-lg text-sm flex items-start gap-3 transition-all";
                alertIcon.innerHTML = `<svg class="h-4 w-4 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`;
            } else {
                alert.className = "p-4 bg-destructive/10 border border-destructive/20 text-destructive rounded-lg text-sm flex items-start gap-3 transition-all";
                alertIcon.innerHTML = `<svg class="h-4 w-4 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`;
            }
        }

        async function testDatabase() {
            const btn = document.getElementById('btn-test-db');
            const spinner = document.getElementById('spinner-test-db');
            const form = document.getElementById('install-form');
            const formData = new FormData(form);

            btn.disabled = true;
            spinner.classList.remove('hidden');

            try {
                const response = await fetch('/install/test-db', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData
                });
                
                const data = await response.json();
                showDbAlert(data.success, data.message);
            } catch (err) {
                showDbAlert(false, "Could not contact server. Please verify your connection details.");
            } finally {
                btn.disabled = false;
                spinner.classList.add('hidden');
            }
        }

        function appendLog(message, isError = false) {
            const container = document.getElementById('console-logs');
            const log = document.createElement('div');
            log.className = isError ? 'text-destructive font-semibold' : 'text-zinc-300';
            log.innerText = `> ${message}`;
            container.appendChild(log);
            container.scrollTop = container.scrollHeight;
        }

        function updateProgress(percent, status) {
            document.getElementById('progress-bar').style.width = `${percent}%`;
            document.getElementById('progress-percent').innerText = `${percent}%`;
            document.getElementById('progress-status').innerText = status;
        }

        async function fetchWithRetry(url, options, retries = 10, delay = 1500) {
            for (let i = 0; i < retries; i++) {
                try {
                    const response = await fetch(url, options);
                    if (!response.ok) {
                        throw new Error(`Server returned status ${response.status}`);
                    }
                    return response;
                } catch (err) {
                    if (i === retries - 1) {
                        throw err;
                    }
                    appendLog(`Connection lost or server restarting, retrying in ${delay}ms... (Attempt ${i + 1}/${retries})`);
                    await new Promise(resolve => setTimeout(resolve, delay));
                }
            }
        }

        async function runInstallation() {
            // Basic validation
            const appName = document.getElementById('app_name').value.trim();
            const appUrl = document.getElementById('app_url').value.trim();
            const adminName = document.getElementById('admin_name').value.trim();
            const adminEmail = document.getElementById('admin_email').value.trim();
            const adminPassword = document.getElementById('admin_password').value.trim();
            const adminPasswordConf = document.getElementById('admin_password_confirmation').value.trim();
            const alert = document.getElementById('admin-alert');
            const alertText = document.getElementById('admin-alert-text');

            if (!appName || !appUrl || !adminName || !adminEmail || !adminPassword) {
                alert.classList.remove('hidden');
                alertText.innerText = "Please complete all settings and credentials fields.";
                return;
            }

            if (adminPassword !== adminPasswordConf) {
                alert.classList.remove('hidden');
                alertText.innerText = "Administrator password confirmation does not match.";
                return;
            }

            if (adminPassword.length < 8) {
                alert.classList.remove('hidden');
                alertText.innerText = "Administrator password must be at least 8 characters long.";
                return;
            }

            alert.classList.add('hidden');
            document.getElementById('error-actions').classList.add('hidden');
            document.getElementById('progress-bar').className = "bg-primary h-full w-1/12 rounded-full transition-all duration-500 ease-out animate-pulse";
            document.getElementById('status-title').innerText = "Installing stream-xlocal";
            document.getElementById('status-desc').innerText = "Setting up environment, creating tables, and seeding databases. Please do not close this window.";
            
            goToStep(4);

            const form = document.getElementById('install-form');

            try {
                // STEP 1: Preparation (Write environment values to .env)
                updateProgress(10, "Preparing deployment environment...");
                appendLog("Writing configuration values in environment (.env).");
                
                const formData1 = new FormData(form);
                formData1.append('step', 'prepare');
                
                let response = await fetchWithRetry('/install/proceed', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData1
                });
                let data = await response.json();
                
                if (!data.success) {
                    throw new Error(data.message || "Preparation failed.");
                }

                // STEP 2: Database Migration
                updateProgress(35, "Creating database schemas...");
                appendLog("Executing Artisan migrations (migrate:fresh --force).");
                
                const formData2 = new FormData(form);
                formData2.append('step', 'migrate');
                
                response = await fetchWithRetry('/install/proceed', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData2
                });
                data = await response.json();

                if (!data.success) {
                    throw new Error(data.message || "Database migrations failed.");
                }

                // STEP 3: Seeding & SuperAdmin Creation
                updateProgress(70, "Seeding reference records & creating admin account...");
                appendLog("Running default seeds: creating system reference data & roles. Setting up SuperAdmin account...");
                
                const formData3 = new FormData(form);
                formData3.append('step', 'seed');
                
                response = await fetchWithRetry('/install/proceed', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData3
                });
                data = await response.json();

                if (!data.success) {
                    throw new Error(data.message || "Database seeding and admin setup failed.");
                }

                // STEP 4: Completed
                updateProgress(100, "Installation complete!");
                appendLog("System installation succeeded. Writing lock files.", false);
                
                document.getElementById('summary-url').innerText = appUrl;
                document.getElementById('summary-email').innerText = adminEmail;
                
                setTimeout(() => {
                    goToStep(5);
                }, 1200);

            } catch (err) {
                updateProgress(0, "Installation failed!");
                document.getElementById('progress-bar').classList.remove('animate-pulse');
                document.getElementById('progress-bar').className = "bg-destructive h-full w-full rounded-full";
                document.getElementById('status-title').innerText = "Installation Failed";
                document.getElementById('status-desc').innerText = "Please resolve the error below and restart setup.";
                document.getElementById('error-actions').classList.remove('hidden');
                appendLog(err.message || err, true);
            }
        }
    </script>
</body>
</html>
