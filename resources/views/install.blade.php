<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Wizard - stream-xlocal</title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts: Instrument Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <script>
        // Tailwind config to match shadcn neutral theme and system dark mode
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Instrument Sans"', 'sans-serif'],
                    },
                    colors: {
                        border: 'hsl(var(--border))',
                        input: 'hsl(var(--input))',
                        ring: 'hsl(var(--ring))',
                        background: 'hsl(var(--background))',
                        foreground: 'hsl(var(--foreground))',
                        primary: {
                            DEFAULT: 'hsl(var(--primary))',
                            foreground: 'hsl(var(--primary-foreground))',
                        },
                        secondary: {
                            DEFAULT: 'hsl(var(--secondary))',
                            foreground: 'hsl(var(--secondary-foreground))',
                        },
                        muted: {
                            DEFAULT: 'hsl(var(--muted))',
                            foreground: 'hsl(var(--muted-foreground))',
                        },
                        card: {
                            DEFAULT: 'hsl(var(--card))',
                            foreground: 'hsl(var(--card-foreground))',
                        },
                    },
                }
            }
        };

        // Initialize theme
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    <style>
        :root {
            --background: 0 0% 100%;
            --foreground: 0 0% 3.9%;
            --card: 0 0% 100%;
            --card-foreground: 0 0% 3.9%;
            --primary: 0 0% 9%;
            --primary-foreground: 0 0% 98%;
            --secondary: 0 0% 96.1%;
            --secondary-foreground: 0 0% 9%;
            --muted: 0 0% 96.1%;
            --muted-foreground: 0 0% 45.1%;
            --border: 0 0% 89.8%;
            --input: 0 0% 89.8%;
            --ring: 0 0% 3.9%;
        }

        .dark {
            --background: 0 0% 3.9%;
            --foreground: 0 0% 98%;
            --card: 0 0% 3.9%;
            --card-foreground: 0 0% 98%;
            --primary: 0 0% 98%;
            --primary-foreground: 0 0% 9%;
            --secondary: 0 0% 14.9%;
            --secondary-foreground: 0 0% 98%;
            --muted: 0 0% 14.9%;
            --muted-foreground: 0 0% 63.9%;
            --border: 0 0% 14.9%;
            --input: 0 0% 14.9%;
            --ring: 0 0% 83.1%;
        }

        body {
            background-color: hsl(var(--background));
            color: hsl(var(--foreground));
        }
    </style>
</head>
<body class="h-full flex flex-col justify-between font-sans antialiased selection:bg-neutral-200 dark:selection:bg-neutral-800">

    <!-- Header -->
    <header class="border-b border-zinc-200 dark:border-zinc-800 bg-white/50 dark:bg-zinc-950/50 backdrop-blur-md sticky top-0 z-50">
        <div class="max-w-4xl mx-auto px-6 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="h-8 w-8 rounded-lg bg-zinc-900 dark:bg-zinc-100 flex items-center justify-center text-white dark:text-zinc-950 font-bold text-lg shadow-sm">
                    x
                </div>
                <span class="font-semibold text-lg tracking-tight">stream-xlocal</span>
                <span class="text-xs px-2 py-0.5 rounded-full bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400 font-medium">Setup Wizard</span>
            </div>
            
            <button onclick="toggleDarkMode()" class="h-9 w-9 rounded-md border border-zinc-200 dark:border-zinc-800 flex items-center justify-center hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors" aria-label="Toggle Theme">
                <!-- Sun Icon -->
                <svg id="theme-sun" class="h-[1.2rem] w-[1.2rem] text-zinc-800 dark:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="4"></circle>
                    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
                </svg>
                <!-- Moon Icon -->
                <svg id="theme-moon" class="h-[1.2rem] w-[1.2rem] text-zinc-100 hidden dark:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>
                </svg>
            </button>
        </div>
    </header>

    <!-- Main Container -->
    <main class="flex-grow flex items-center justify-center py-10 px-4">
        <div class="w-full max-w-2xl bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xl overflow-hidden transition-all duration-300">
            
            <!-- Progress Stepper -->
            <div class="px-8 py-5 border-b border-zinc-200 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-900/50 flex justify-between items-center select-none">
                <div class="flex items-center space-x-2">
                    <span id="step-badge-1" class="h-6 w-6 rounded-full bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-950 text-xs font-semibold flex items-center justify-center transition-all duration-300">1</span>
                    <span id="step-text-1" class="text-sm font-medium text-zinc-900 dark:text-zinc-100">Requirements</span>
                </div>
                <div class="h-px bg-zinc-200 dark:bg-zinc-800 flex-grow mx-4"></div>
                <div class="flex items-center space-x-2">
                    <span id="step-badge-2" class="h-6 w-6 rounded-full bg-zinc-200 dark:bg-zinc-800 text-zinc-500 dark:text-zinc-400 text-xs font-semibold flex items-center justify-center transition-all duration-300">2</span>
                    <span id="step-text-2" class="text-sm font-medium text-zinc-400 dark:text-zinc-500">Database</span>
                </div>
                <div class="h-px bg-zinc-200 dark:bg-zinc-800 flex-grow mx-4"></div>
                <div class="flex items-center space-x-2">
                    <span id="step-badge-3" class="h-6 w-6 rounded-full bg-zinc-200 dark:bg-zinc-800 text-zinc-500 dark:text-zinc-400 text-xs font-semibold flex items-center justify-center transition-all duration-300">3</span>
                    <span id="step-text-3" class="text-sm font-medium text-zinc-400 dark:text-zinc-500">Account</span>
                </div>
                <div class="h-px bg-zinc-200 dark:bg-zinc-800 flex-grow mx-4 text-center"></div>
                <div class="flex items-center space-x-2">
                    <span id="step-badge-4" class="h-6 w-6 rounded-full bg-zinc-200 dark:bg-zinc-800 text-zinc-500 dark:text-zinc-400 text-xs font-semibold flex items-center justify-center transition-all duration-300">4</span>
                    <span id="step-text-4" class="text-sm font-medium text-zinc-400 dark:text-zinc-500">Finish</span>
                </div>
            </div>

            <!-- Wizard Steps Forms -->
            <form id="install-form" onsubmit="event.preventDefault();" class="p-8">
                @csrf

                <!-- STEP 1: Requirements Check -->
                <div id="step-content-1" class="space-y-6">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight">System Compatibility</h2>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">Verifying PHP configuration and directory permissions before starting the installation.</p>
                    </div>

                    <div class="space-y-4">
                        <div class="border border-zinc-200 dark:border-zinc-800 rounded-lg overflow-hidden">
                            <div class="bg-zinc-50 dark:bg-zinc-900/50 px-4 py-2 text-xs font-semibold tracking-wider text-zinc-500 dark:text-zinc-400 border-b border-zinc-200 dark:border-zinc-800">
                                PHP CONFIGURATION
                            </div>
                            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                                @foreach($requirements as $name => $passed)
                                    <div class="px-4 py-3 flex items-center justify-between text-sm">
                                        <span class="text-zinc-700 dark:text-zinc-300">{{ $name }}</span>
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

                        <div class="border border-zinc-200 dark:border-zinc-800 rounded-lg overflow-hidden">
                            <div class="bg-zinc-50 dark:bg-zinc-900/50 px-4 py-2 text-xs font-semibold tracking-wider text-zinc-500 dark:text-zinc-400 border-b border-zinc-200 dark:border-zinc-800">
                                DIRECTORY PERMISSIONS
                            </div>
                            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                                @foreach($permissions as $name => $passed)
                                    <div class="px-4 py-3 flex items-center justify-between text-sm">
                                        <span class="text-zinc-700 dark:text-zinc-300">{{ $name }}</span>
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

                    <div class="flex justify-end pt-4">
                        @if($allPassed)
                            <button type="button" onclick="goToStep(2)" class="px-5 py-2.5 rounded-lg bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-950 font-medium text-sm hover:bg-zinc-800 dark:hover:bg-zinc-200 shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-zinc-950 dark:focus:ring-zinc-100">
                                Continue Setup
                            </button>
                        @else
                            <button type="button" onclick="window.location.reload()" class="px-5 py-2.5 rounded-lg bg-rose-600 hover:bg-rose-500 text-white font-medium text-sm shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-rose-500">
                                Recheck Requirements
                            </button>
                        @endif
                    </div>
                </div>

                <!-- STEP 2: Database Settings -->
                <div id="step-content-2" class="hidden space-y-6">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight">Database Settings</h2>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">Configure connection settings to map database resources.</p>
                    </div>

                    <div class="space-y-4">
                        <!-- Connection Type -->
                        <div class="space-y-2">
                            <label class="text-sm font-medium tracking-tight" for="db_connection">Database Driver</label>
                            <select id="db_connection" name="db_connection" onchange="toggleDatabaseFields()" class="w-full h-10 px-3 py-2 bg-transparent border border-zinc-200 dark:border-zinc-800 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-100 focus:border-transparent transition-all">
                                <option class="bg-white dark:bg-zinc-900" value="mysql">MySQL / MariaDB</option>
                                <option class="bg-white dark:bg-zinc-900" value="sqlite">SQLite</option>
                            </select>
                        </div>

                        <!-- MySQL Fields -->
                        <div id="mysql-fields-container" class="grid grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-medium tracking-tight" for="db_host">Host</label>
                                <input type="text" id="db_host" name="db_host" value="127.0.0.1" placeholder="127.0.0.1" class="w-full h-10 px-3 py-2 bg-transparent border border-zinc-200 dark:border-zinc-800 rounded-md text-sm placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-100 focus:border-transparent transition-all">
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-medium tracking-tight" for="db_port">Port</label>
                                <input type="text" id="db_port" name="db_port" value="3306" placeholder="3306" class="w-full h-10 px-3 py-2 bg-transparent border border-zinc-200 dark:border-zinc-800 rounded-md text-sm placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-100 focus:border-transparent transition-all">
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-medium tracking-tight" for="db_username">Username</label>
                                <input type="text" id="db_username" name="db_username" placeholder="Database User" class="w-full h-10 px-3 py-2 bg-transparent border border-zinc-200 dark:border-zinc-800 rounded-md text-sm placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-100 focus:border-transparent transition-all">
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-medium tracking-tight" for="db_password">Password</label>
                                <input type="password" id="db_password" name="db_password" placeholder="Database Password" class="w-full h-10 px-3 py-2 bg-transparent border border-zinc-200 dark:border-zinc-800 rounded-md text-sm placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-100 focus:border-transparent transition-all">
                            </div>
                        </div>

                        <!-- Database Name / File Path -->
                        <div class="space-y-2">
                            <label class="text-sm font-medium tracking-tight" id="db_database_label" for="db_database">Database Name</label>
                            <input type="text" id="db_database" name="db_database" placeholder="e.g. stream_xlocal" class="w-full h-10 px-3 py-2 bg-transparent border border-zinc-200 dark:border-zinc-800 rounded-md text-sm placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-100 focus:border-transparent transition-all">
                        </div>

                        <!-- Test Connection Result Alert -->
                        <div id="db-alert" class="hidden p-3 rounded-lg border text-sm flex items-start space-x-2.5 transition-all">
                            <span id="db-alert-icon" class="mt-0.5"></span>
                            <span id="db-alert-text"></span>
                        </div>
                    </div>

                    <div class="flex justify-between items-center pt-4">
                        <button type="button" onclick="goToStep(1)" class="px-4 py-2 border border-zinc-200 dark:border-zinc-800 rounded-lg text-sm font-medium hover:bg-zinc-100 dark:hover:bg-zinc-900 transition-colors">
                            Back
                        </button>
                        <div class="flex space-x-3">
                            <button type="button" id="btn-test-db" onclick="testDatabase()" class="px-4 py-2 border border-zinc-200 dark:border-zinc-800 rounded-lg text-sm font-medium hover:bg-zinc-100 dark:hover:bg-zinc-900 transition-all flex items-center space-x-1.5">
                                <span id="spinner-test-db" class="hidden border-2 border-zinc-300 border-t-zinc-900 h-4 w-4 rounded-full animate-spin"></span>
                                <span>Test Connection</span>
                            </button>
                            <button type="button" onclick="validateStep2()" class="px-5 py-2.5 rounded-lg bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-950 font-medium text-sm hover:bg-zinc-800 dark:hover:bg-zinc-200 shadow-sm transition-all">
                                Continue
                            </button>
                        </div>
                    </div>
                </div>

                <!-- STEP 3: Admin Account & Setup -->
                <div id="step-content-3" class="hidden space-y-6">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight">System & Admin Settings</h2>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">Configure application metadata and administrator credentials.</p>
                    </div>

                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-medium tracking-tight" for="app_name">App Name</label>
                                <input type="text" id="app_name" name="app_name" value="xLocal" placeholder="App Name" class="w-full h-10 px-3 py-2 bg-transparent border border-zinc-200 dark:border-zinc-800 rounded-md text-sm placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-100 focus:border-transparent transition-all">
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-medium tracking-tight" for="app_url">App URL</label>
                                <input type="text" id="app_url" name="app_url" value="{{ url('/') }}" placeholder="https://example.com" class="w-full h-10 px-3 py-2 bg-transparent border border-zinc-200 dark:border-zinc-800 rounded-md text-sm placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-100 focus:border-transparent transition-all">
                            </div>
                        </div>

                        <div class="h-px bg-zinc-200 dark:bg-zinc-800 my-2"></div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium tracking-tight" for="admin_name">SuperAdmin Name</label>
                            <input type="text" id="admin_name" name="admin_name" placeholder="Administrator Full Name" class="w-full h-10 px-3 py-2 bg-transparent border border-zinc-200 dark:border-zinc-800 rounded-md text-sm placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-100 focus:border-transparent transition-all">
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium tracking-tight" for="admin_email">SuperAdmin Email</label>
                            <input type="email" id="admin_email" name="admin_email" placeholder="admin@example.com" class="w-full h-10 px-3 py-2 bg-transparent border border-zinc-200 dark:border-zinc-800 rounded-md text-sm placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-100 focus:border-transparent transition-all">
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="text-sm font-medium tracking-tight" for="admin_password">Password</label>
                                <input type="password" id="admin_password" name="admin_password" placeholder="Min. 8 characters" class="w-full h-10 px-3 py-2 bg-transparent border border-zinc-200 dark:border-zinc-800 rounded-md text-sm placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-100 focus:border-transparent transition-all">
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-medium tracking-tight" for="admin_password_confirmation">Confirm Password</label>
                                <input type="password" id="admin_password_confirmation" name="admin_password_confirmation" placeholder="Confirm password" class="w-full h-10 px-3 py-2 bg-transparent border border-zinc-200 dark:border-zinc-800 rounded-md text-sm placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-100 focus:border-transparent transition-all">
                            </div>
                        </div>

                        <!-- Form Error Alert -->
                        <div id="admin-alert" class="hidden p-3 bg-rose-50 border border-rose-200 dark:bg-rose-950/20 dark:border-rose-900/50 text-rose-800 dark:text-rose-300 rounded-lg text-sm flex items-start space-x-2.5 transition-all">
                            <svg class="h-4 w-4 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            <span id="admin-alert-text"></span>
                        </div>
                    </div>

                    <div class="flex justify-between items-center pt-4">
                        <button type="button" onclick="goToStep(2)" class="px-4 py-2 border border-zinc-200 dark:border-zinc-800 rounded-lg text-sm font-medium hover:bg-zinc-100 dark:hover:bg-zinc-900 transition-colors">
                            Back
                        </button>
                        <button type="button" onclick="runInstallation()" class="px-6 py-2.5 rounded-lg bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-950 font-semibold text-sm hover:bg-zinc-800 dark:hover:bg-zinc-200 shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-zinc-950">
                            Run Installation
                        </button>
                    </div>
                </div>

                <!-- STEP 4: Installation Progress -->
                <div id="step-content-4" class="hidden space-y-8 py-4">
                    <div class="text-center space-y-2">
                        <h2 class="text-xl font-semibold tracking-tight" id="status-title">Installing stream-xlocal</h2>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400" id="status-desc">Setting up environment, creating tables, and seeding databases. Please do not close this window.</p>
                    </div>

                    <!-- Progress Loader -->
                    <div class="space-y-3">
                        <div class="w-full bg-zinc-100 dark:bg-zinc-800 h-2 rounded-full overflow-hidden">
                            <div id="progress-bar" class="bg-zinc-900 dark:bg-zinc-100 h-full w-1/12 rounded-full transition-all duration-500 ease-out animate-pulse"></div>
                        </div>
                        <div class="flex justify-between text-xs text-zinc-500 dark:text-zinc-400 px-1">
                            <span id="progress-status">Writing environment settings...</span>
                            <span id="progress-percent">10%</span>
                        </div>
                    </div>

                    <!-- Console logs simulated area -->
                    <div class="bg-zinc-900 dark:bg-zinc-950 rounded-lg p-4 border border-zinc-800 font-mono text-[11px] text-zinc-400 space-y-1.5 h-36 overflow-y-auto" id="console-logs">
                        <div class="text-zinc-500">> Initiating deployment script...</div>
                        <div class="text-emerald-500">> Requirements verification: Completed.</div>
                    </div>
                </div>

                <!-- STEP 5: Success Panel -->
                <div id="step-content-5" class="hidden space-y-6 py-6 text-center">
                    <div class="flex justify-center">
                        <div class="h-16 w-16 bg-emerald-100 dark:bg-emerald-950/50 rounded-full flex items-center justify-center text-emerald-600 dark:text-emerald-400 animate-bounce">
                            <svg class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <h2 class="text-2xl font-bold tracking-tight">System Installed Successfully!</h2>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400 max-w-md mx-auto">Your stream-xlocal dashboard has been set up correctly and is ready for use.</p>
                    </div>

                    <div class="bg-zinc-50 dark:bg-zinc-900/50 border border-zinc-200 dark:border-zinc-800 p-4 rounded-lg text-sm text-left max-w-md mx-auto space-y-2">
                        <div class="font-medium text-zinc-800 dark:text-zinc-200 border-b border-zinc-200 dark:border-zinc-800 pb-1.5">Setup details:</div>
                        <div class="grid grid-cols-3 gap-y-1 text-zinc-600 dark:text-zinc-400">
                            <div>App URL:</div>
                            <div class="col-span-2 font-mono text-xs" id="summary-url"></div>
                            <div>Admin User:</div>
                            <div class="col-span-2 font-mono text-xs" id="summary-email"></div>
                        </div>
                    </div>

                    <div class="pt-4">
                        <a href="{{ url('/') }}" class="inline-flex justify-center px-6 py-3 rounded-lg bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-950 font-semibold text-sm hover:bg-zinc-800 dark:hover:bg-zinc-200 shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-zinc-950">
                            Go to App Dashboard
                        </a>
                    </div>
                </div>

            </form>
        </div>
    </main>

    <!-- Footer -->
    <footer class="py-6 border-t border-zinc-200 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-950/20 text-center">
        <p class="text-xs text-zinc-500 dark:text-zinc-400">
            Powered by Laravel 13 & Tailwind CSS v4. &copy; {{ date('Y') }} xLocal.
        </p>
    </footer>

    <!-- Wizard Javascript Logic -->
    <script>
        let currentStep = 1;

        function toggleDarkMode() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.theme = 'light';
            } else {
                document.documentElement.classList.add('dark');
                localStorage.theme = 'dark';
            }
        }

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
                        badge.className = "h-6 w-6 rounded-full bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-950 text-xs font-semibold flex items-center justify-center transition-all duration-300 shadow-md ring-2 ring-offset-2 ring-zinc-900 dark:ring-zinc-100 dark:ring-offset-zinc-950";
                        text.className = "text-sm font-semibold text-zinc-900 dark:text-zinc-100";
                    } else {
                        // Pending steps
                        badge.innerHTML = i;
                        badge.className = "h-6 w-6 rounded-full bg-zinc-200 dark:bg-zinc-800 text-zinc-500 dark:text-zinc-400 text-xs font-semibold flex items-center justify-center transition-all duration-300";
                        text.className = "text-sm font-medium text-zinc-400 dark:text-zinc-500";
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
                alert.className = "p-3 bg-emerald-50 border border-emerald-200 dark:bg-emerald-950/20 dark:border-emerald-900/50 text-emerald-800 dark:text-emerald-300 rounded-lg text-sm flex items-start space-x-2.5 transition-all";
                alertIcon.innerHTML = `<svg class="h-4 w-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`;
            } else {
                alert.className = "p-3 bg-rose-50 border border-rose-200 dark:bg-rose-950/20 dark:border-rose-900/50 text-rose-800 dark:text-rose-300 rounded-lg text-sm flex items-start space-x-2.5 transition-all";
                alertIcon.innerHTML = `<svg class="h-4 w-4 text-rose-600 dark:text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`;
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
            log.className = isError ? 'text-rose-500' : 'text-zinc-300';
            log.innerText = `> ${message}`;
            container.appendChild(log);
            container.scrollTop = container.scrollHeight;
        }

        function updateProgress(percent, status) {
            document.getElementById('progress-bar').style.width = `${percent}%`;
            document.getElementById('progress-percent').innerText = `${percent}%`;
            document.getElementById('progress-status').innerText = status;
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
            goToStep(4);

            // Start step-by-step progress visual feedback
            setTimeout(() => updateProgress(20, "Writing environment values to .env..."), 500);
            setTimeout(() => appendLog("Updating configuration values in environment (.env)."), 600);

            setTimeout(() => updateProgress(40, "Clearing config cache & connecting database..."), 1500);
            setTimeout(() => appendLog("Flushing configuration cache, setting connection routes..."), 1600);

            setTimeout(() => updateProgress(65, "Running database migrations..."), 3000);
            setTimeout(() => appendLog("Executing Artisan migrations (migrate:fresh --force). Creating system schemas."), 3100);

            setTimeout(() => updateProgress(85, "Seeding reference records & creating admin account..."), 5000);
            setTimeout(() => appendLog("Running default seeds: creating system reference data & roles. Setting up SuperAdmin account..."), 5100);

            const form = document.getElementById('install-form');
            const formData = new FormData(form);

            try {
                const response = await fetch('/install/proceed', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    setTimeout(() => {
                        updateProgress(100, "Installation complete!");
                        appendLog("System installation succeeded. Writing lock files.", false);
                        
                        document.getElementById('summary-url').innerText = appUrl;
                        document.getElementById('summary-email').innerText = adminEmail;
                        
                        setTimeout(() => {
                            goToStep(5);
                        }, 1200);
                    }, 6500);
                } else {
                    updateProgress(0, "Installation failed!");
                    document.getElementById('progress-bar').classList.remove('animate-pulse');
                    document.getElementById('progress-bar').className = "bg-rose-600 h-full w-full rounded-full";
                    document.getElementById('status-title').innerText = "Installation Failed";
                    document.getElementById('status-desc').innerText = "Please resolve the error below and restart setup.";
                    appendLog(data.message, true);
                }
            } catch (err) {
                updateProgress(0, "Installation failed!");
                document.getElementById('status-title').innerText = "Server Error";
                appendLog("Could not connect to the installation runner. Server returned an error.", true);
            }
        }
    </script>
</body>
</html>
