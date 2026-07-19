<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class InstallController extends Controller
{
    /**
     * Display the installation page with requirements and checks.
     */
    public function index()
    {
        $requirements = $this->checkRequirements();
        $permissions = $this->checkPermissions();
        $allPassed = ! in_array(false, $requirements, true) && ! in_array(false, $permissions, true);

        return view('install', compact('requirements', 'permissions', 'allPassed'));
    }

    /**
     * Test the database connection using input credentials.
     */
    public function testDbConnection(Request $request)
    {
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
    public function install(Request $request)
    {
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
            // 1. Write configurations to .env
            $envData = [
                'APP_NAME' => $request->app_name,
                'APP_ENV' => 'production',
                'APP_DEBUG' => 'false',
                'APP_URL' => $request->app_url,
                'DB_CONNECTION' => $request->db_connection,
                'DB_DATABASE' => $request->db_database,
            ];

            if ($request->db_connection === 'mysql') {
                $envData['DB_HOST'] = $request->db_host;
                $envData['DB_PORT'] = $request->db_port;
                $envData['DB_USERNAME'] = $request->db_username;
                $envData['DB_PASSWORD'] = $request->db_password ?? '';
            }

            $this->updateEnv($envData);

            // Clear configuration cache so the new settings are loaded
            Artisan::call('config:clear');

            // 2. Set database connection parameters dynamically for the run
            if ($request->db_connection === 'sqlite') {
                $dbConfig = [
                    'driver' => 'sqlite',
                    'database' => $request->db_database,
                    'foreign_key_constraints' => true,
                ];
            } else {
                $dbConfig = [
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

            config(['database.connections.mysql' => $dbConfig]);
            config(['database.default' => $request->db_connection]);
            DB::purge();
            DB::reconnect();

            // 3. Generate App Key if empty
            if (empty(config('app.key'))) {
                Artisan::call('key:generate', ['--force' => true]);
            }

            // 4. Run database migrations
            Artisan::call('migrate:fresh', ['--force' => true]);

            // 5. Run database seeders
            Artisan::call('db:seed', ['--force' => true]);

            // 6. Create the custom administrator account
            // Since DatabaseSeeder seeds one user, we will update or create the SuperAdmin user
            User::updateOrCreate(
                ['role' => UserRole::SuperAdmin],
                [
                    'name' => $request->admin_name,
                    'email' => $request->admin_email,
                    'password' => Hash::make($request->admin_password),
                    'password_changed_at' => now(),
                ]
            );

            // 7. Write the installed lock file
            file_put_contents(storage_path('installed'), date('Y-m-d H:i:s'));

            return response()->json(['success' => true, 'message' => 'Installation completed successfully!']);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Installation failed: '.$e->getMessage()]);
        }
    }

    /**
     * Check php requirements.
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
     */
    protected function updateEnv(array $data)
    {
        $envPath = base_path('.env');
        if (! file_exists($envPath)) {
            copy(base_path('.env.example'), $envPath);
        }

        $content = file_get_contents($envPath);

        foreach ($data as $key => $value) {
            // Escape value if it contains spaces or special characters
            if (preg_match('/\s/', $value) || str_contains($value, '$')) {
                $value = '"'.str_replace('"', '\\"', $value).'"';
            }

            $pattern = "/^{$key}=.*/m";
            if (preg_match($pattern, $content)) {
                $content = preg_replace($pattern, "{$key}={$value}", $content);
            } else {
                $content .= "\n{$key}={$value}";
            }
        }

        file_put_contents($envPath, $content);
    }
}
