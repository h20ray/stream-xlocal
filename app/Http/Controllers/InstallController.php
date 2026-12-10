<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RedirectIfNotInstalled;
use App\Models\User;
use App\UserRole;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InstallController extends Controller
{
    /**
     * Display the installation page with requirements and checks.
     */
    public function index(): View|Factory|RedirectResponse
    {
        if (RedirectIfNotInstalled::isInstalled()) {
            return redirect()->route('home');
        }

        $requirements = $this->checkRequirements();
        $permissions = $this->checkPermissions();
        $allPassed = ! in_array(false, $requirements, true) && ! in_array(false, $permissions, true);

        return view('install', compact('requirements', 'permissions', 'allPassed'));
    }

    /**
     * Test the database connection using input credentials.
     */
    public function testDbConnection(Request $request): JsonResponse
    {
        if (RedirectIfNotInstalled::isInstalled()) {
            return response()->json(['success' => false, 'message' => 'Application is already installed.'], 403);
        }

        $request->validate([
            'db_connection' => 'required|string|in:mysql,sqlite',
            'db_host' => 'required_if:db_connection,mysql|string|nullable',
            'db_port' => 'required_if:db_connection,mysql|numeric|nullable',
            'db_database' => 'required|string',
            'db_username' => 'required_if:db_connection,mysql|string|nullable',
            'db_password' => 'string|nullable',
        ]);

        $connection = $request->db_connection;

        if ($connection === 'sqlite') {
            $config = [
                'driver' => 'sqlite',
                'database' => $request->db_database,
                'foreign_key_constraints' => true,
            ];
        } else {
            $config = [
                'driver' => 'mysql',
                'host' => $request->db_host,
                'port' => $request->db_port,
                'database' => $request->db_database,
                'username' => $request->db_username,
                'password' => $request->db_password,
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
            ];
        }

        config(['database.connections.install_test' => $config]);

        try {
            DB::connection('install_test')->getPdo();

            return response()->json(['success' => true, 'message' => 'Database connection successful!']);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Run the installation process.
     */
    public function install(Request $request): JsonResponse
    {
        if (RedirectIfNotInstalled::isInstalled()) {
            return response()->json(['success' => false, 'message' => 'Application is already installed.'], 403);
        }

        $step = $request->input('step', 'all');

        Log::info("Install step '{$step}' started. Session driver: ".config('session.driver').', DB Connection: '.config('database.default'));

        if ($step === 'prepare' || $step === 'all') {
            $request->validate([
                'app_name' => 'required|string|max:255',
                'app_url' => 'required|url',
                'db_connection' => 'required|string|in:mysql,sqlite',
                'db_host' => 'required_if:db_connection,mysql|string|nullable',
                'db_port' => 'required_if:db_connection,mysql|numeric|nullable',
                'db_database' => 'required|string',
                'db_username' => 'required_if:db_connection,mysql|string|nullable',
                'db_password' => 'string|nullable',
                'admin_name' => 'required|string|max:255',
                'admin_email' => 'required|email|max:255',
                'admin_password' => 'required|string|min:8|max:255',
            ]);

            try {
                // Switch session store to 'file' before starting.
                config(['session.driver' => 'file']);
                /** @var SessionManager $sessionManager */
                $sessionManager = app('session');
                $sessionManager->forgetDrivers();

                $isSqlite = $request->db_connection === 'sqlite';

                // Resolve the SQLite path to an absolute path and create the file if missing.
                $dbDatabase = $request->db_database;
                if ($isSqlite) {
                    $isAbsolute = str_starts_with($dbDatabase, '/')
                        || (strlen($dbDatabase) > 2 && ctype_alpha($dbDatabase[0]) && $dbDatabase[1] === ':');

                    if (! $isAbsolute) {
                        $dbDatabase = (! str_contains($dbDatabase, '/') && ! str_contains($dbDatabase, '\\'))
                            ? database_path($dbDatabase.'.sqlite')
                            : base_path($dbDatabase);
                    }

                    if (! file_exists($dbDatabase) && ! touch($dbDatabase)) {
                        return response()->json(['success' => false, 'message' => "Cannot create SQLite database file at: {$dbDatabase}."]);
                    }
                }

                // Generate APP_KEY if missing.
                $appKey = config('app.key');
                if (empty($appKey)) {
                    $appKey = 'base64:'.base64_encode(random_bytes(32));
                }

                // Write environment config to .env.
                $envData = [
                    'APP_NAME' => $request->app_name,
                    'APP_ENV' => 'production',
                    'APP_KEY' => $appKey,
                    'APP_DEBUG' => 'false',
                    'APP_URL' => $request->app_url,
                    'DB_CONNECTION' => $request->db_connection,
                    'DB_DATABASE' => $dbDatabase,
                    'SESSION_DRIVER' => 'file',
                ];

                if (! $isSqlite) {
                    $envData['DB_HOST'] = $request->db_host;
                    $envData['DB_PORT'] = $request->db_port;
                    $envData['DB_USERNAME'] = $request->db_username;
                    $envData['DB_PASSWORD'] = $request->db_password ?? '';
                }

                $this->updateEnv($envData);

                // Clear cached configuration.
                Artisan::call('config:clear');

                if ($step === 'prepare') {
                    return response()->json(['success' => true, 'message' => 'Environment configuration written successfully.']);
                }
            } catch (\Throwable $e) {
                return response()->json(['success' => false, 'message' => 'Preparation failed: '.$e->getMessage()]);
            }
        }

        if ($step === 'migrate' || $step === 'all') {
            try {
                set_time_limit(0);
                ini_set('memory_limit', '512M');

                Artisan::call('migrate', ['--force' => true]);

                if ($step === 'migrate') {
                    return response()->json(['success' => true, 'message' => 'Database migrations completed successfully.']);
                }
            } catch (\Throwable $e) {
                return response()->json(['success' => false, 'message' => 'Migration failed: '.$e->getMessage()]);
            }
        }

        if ($step === 'seed' || $step === 'all') {
            $validated = $request->validate([
                'admin_name' => 'required|string|max:255',
                'admin_email' => 'required|email|max:255',
                'admin_password' => 'required|string|min:8|max:255',
            ]);

            try {
                set_time_limit(0);
                ini_set('memory_limit', '512M');

                // Seed database directly inline using query builder to prevent booting
                // the console application within the HTTP request lifecycle.
                $this->seedDatabase();

                // Create the SuperAdmin account.
                $adminName = $validated['admin_name'];
                $adminEmail = $validated['admin_email'];
                $adminPassword = $validated['admin_password'];

                User::updateOrCreate(
                    ['role' => UserRole::SuperAdmin],
                    [
                        'name' => $adminName,
                        'email' => $adminEmail,
                        'password' => Hash::make($adminPassword),
                        'password_changed_at' => now(),
                    ]
                );

                // Attempt to create storage symbolic link.
                try {
                    Artisan::call('storage:link');
                } catch (\Throwable $e) {
                    Log::warning('Failed to create storage symlink during installation: '.$e->getMessage());
                }

                // Persist installation state in both .env and storage/installed.
                $this->updateEnv(['APP_INSTALLED' => 'true']);
                file_put_contents(storage_path('installed'), date('Y-m-d H:i:s'));

                return response()->json(['success' => true, 'message' => 'Installation completed successfully!']);
            } catch (\Throwable $e) {
                return response()->json(['success' => false, 'message' => 'Seeding failed: '.$e->getMessage()]);
            }
        }

        return response()->json(['success' => false, 'message' => 'Invalid installation step.']);
    }

    /**
     * Seed default radio categories and genres directly using query builder.
     */
    protected function seedDatabase(): void
    {
        $categories = [
            'Music' => 'General music programming across various genres',
            'News/Talk' => 'News updates, talk shows, opinion, and current affairs',
            'Sports' => 'Live sports coverage, sports talk, and analysis',
            'Religious' => 'Religious and spiritual programming',
            'Community' => 'Local community radio, public access programming',
            'Educational' => 'Campus, school, and educational programming',
            'Public Radio' => 'Public broadcasting, non-commercial programming',
            'Variety' => 'Mixed-format programming spanning multiple genres',
            'Ethnic/Multicultural' => 'Programming for specific cultural or language communities',
            'Business/Finance' => 'Business news, financial markets, and economic analysis',
        ];

        $genres = [
            'Pop', 'Top 40 / CHR', 'Adult Contemporary', 'K-Pop', 'J-Pop', 'Mandopop',
            'Rock', 'Classic Rock', 'Alternative / Indie', 'Metal', 'Punk', 'Hard Rock',
            'Hip Hop / Rap', 'R&B / Soul', 'Reggae', 'Dancehall',
            'Electronic / Dance', 'House', 'Techno', 'Trance', 'Drum and Bass',
            'Jazz', 'Smooth Jazz', 'Blues',
            'Classical', 'Opera',
            'Country', 'Folk', 'Americana', 'Bluegrass',
            'World / International', 'Latin', 'Salsa / Merengue', 'Regional Mexican', 'Bollywood / Indian', 'Afrobeat',
            'Dangdut', 'Koplo', 'Campursari', 'Sundanese', 'Javanese', 'Balinese',
            'Gospel', 'Christian Contemporary', 'Islamic / Nasyid', 'Inspirational',
            'Easy Listening', 'Oldies', 'Golden Oldies',
            'Talk / Interview', 'News / Information', 'Comedy', 'Storytelling / Drama',
        ];

        foreach ($categories as $name => $description) {
            DB::table('radio_taxonomies')->insertOrIgnore([
                'type' => 'category',
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($genres as $name) {
            DB::table('radio_taxonomies')->insertOrIgnore([
                'type' => 'genre',
                'name' => $name,
                'slug' => Str::slug($name),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Check php requirements.
     *
     * @return array<string, bool>
     */
    protected function checkRequirements(): array
    {
        $requirements = [
            'PHP Version (>= 8.3)' => version_compare(PHP_VERSION, '8.3.0', '>='),
            'PDO PHP Extension' => extension_loaded('pdo'),
            'Mbstring PHP Extension' => extension_loaded('mbstring'),
            'OpenSSL PHP Extension' => extension_loaded('openssl'),
            'XML PHP Extension' => extension_loaded('xml'),
            'Tokenizer PHP Extension' => extension_loaded('tokenizer'),
            'Ctype PHP Extension' => extension_loaded('ctype'),
            'JSON PHP Extension' => extension_loaded('json'),
            'Fileinfo PHP Extension' => extension_loaded('fileinfo'),
        ];

        return $requirements;
    }

    /**
     * Check directory write permissions.
     *
     * @return array<string, bool>
     */
    protected function checkPermissions(): array
    {
        return [
            'Storage Directory Writable' => is_writable(storage_path()),
            'Bootstrap Cache Writable' => is_writable(base_path('bootstrap/cache')),
            '.env File Writable (or root folder writable)' => file_exists(base_path('.env')) ? is_writable(base_path('.env')) : is_writable(base_path()),
        ];
    }

    /**
     * Update the .env file with new credentials.
     *
     * @param  array<string, string>  $data
     */
    protected function updateEnv(array $data): void
    {
        $envPath = base_path('.env');
        if (! file_exists($envPath)) {
            copy(base_path('.env.example'), $envPath);
        }

        $content = file_get_contents($envPath);
        if ($content === false) {
            $content = '';
        }
        $lines = explode("\n", $content);

        foreach ($data as $key => $value) {
            // Strip CR/LF to prevent .env newline injection.
            $value = str_replace(["\r", "\n"], '', $value);

            // Escape value if it contains spaces or special characters.
            // Using single quotes prevents Laravel's dotenv parser from performing variable expansion on '$' characters.
            if (preg_match('/\s/', $value) || str_contains($value, '$')) {
                $value = "'".str_replace("'", "\\'", $value)."'";
            }

            $keyFound = false;
            foreach ($lines as $i => $line) {
                if (str_starts_with(trim($line), $key.'=')) {
                    $lines[$i] = "{$key}={$value}";
                    $keyFound = true;
                    break;
                }
            }

            if (! $keyFound) {
                $lines[] = "{$key}={$value}";
            }
        }

        file_put_contents($envPath, implode("\n", $lines));
    }
}
