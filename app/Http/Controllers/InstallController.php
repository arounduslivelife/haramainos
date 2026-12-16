<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Services\EnvWriter;
use Database\Seeders\InitialDataSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PDO;
use Throwable;

class InstallController extends Controller
{
    public function index(): View
    {
        $requirements = $this->checkRequirements();
        $allPassed = collect($requirements['extensions'])->every(fn ($v) => $v)
            && collect($requirements['permissions'])->every(fn ($v) => $v)
            && $requirements['php_ok'];

        return view('install.index', [
            'requirements' => $requirements,
            'allPassed' => $allPassed,
            'defaults' => [
                'app_name' => env('APP_NAME', 'HaramainOS'),
                'app_url' => url('/'),
                'db_connection' => env('DB_CONNECTION', 'mariadb'),
                'db_host' => env('DB_HOST', '127.0.0.1'),
                'db_port' => env('DB_PORT', '3306'),
                'db_database' => env('DB_DATABASE', 'haramainos'),
                'db_username' => env('DB_USERNAME', 'root'),
            ],
        ]);
    }

    public function testConnection(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'db_host' => ['required', 'string'],
            'db_port' => ['required', 'numeric'],
            'db_database' => ['required', 'string'],
            'db_username' => ['required', 'string'],
            'db_password' => ['nullable', 'string'],
        ]);

        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $validated['db_host'],
                $validated['db_port'],
                $validated['db_database']
            );

            $pdo = new PDO(
                $dsn,
                $validated['db_username'],
                $validated['db_password'] ?? '',
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 6,
                ]
            );

            $version = $pdo->query('SELECT VERSION()')->fetchColumn();

            return response()->json([
                'success' => true,
                'message' => 'Koneksi database berhasil! Server: ' . $version,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Koneksi gagal: ' . $e->getMessage(),
            ], 422);
        }
    }

    public function install(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'travel_name' => ['required', 'string', 'max:120'],
            'app_url' => ['required', 'url'],
            'db_connection' => ['required', 'in:mariadb,mysql'],
            'db_host' => ['required', 'string'],
            'db_port' => ['required', 'numeric'],
            'db_database' => ['required', 'string'],
            'db_username' => ['required', 'string'],
            'db_password' => ['nullable', 'string'],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['required', 'email', 'max:150'],
            'admin_password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        try {
            // 1. Write .env (production-ready)
            EnvWriter::update([
                'APP_NAME' => $validated['travel_name'],
                'APP_ENV' => 'production',
                'APP_DEBUG' => 'false',
                'APP_URL' => rtrim($validated['app_url'], '/'),
                'APP_TIMEZONE' => 'Asia/Jakarta',
                'APP_LOCALE' => 'id',
                'DB_CONNECTION' => $validated['db_connection'],
                'DB_HOST' => $validated['db_host'],
                'DB_PORT' => $validated['db_port'],
                'DB_DATABASE' => $validated['db_database'],
                'DB_USERNAME' => $validated['db_username'],
                'DB_PASSWORD' => $validated['db_password'] ?? '',
                'SESSION_DRIVER' => 'file',
                'CACHE_STORE' => 'file',
                'QUEUE_CONNECTION' => 'sync',
            ]);

            if (empty(config('app.key'))) {
                Artisan::call('key:generate', ['--force' => true]);
            }

            // 2. Apply runtime DB config
            $connection = $validated['db_connection'];
            Config::set('database.default', $connection);
            Config::set("database.connections.{$connection}.host", $validated['db_host']);
            Config::set("database.connections.{$connection}.port", $validated['db_port']);
            Config::set("database.connections.{$connection}.database", $validated['db_database']);
            Config::set("database.connections.{$connection}.username", $validated['db_username']);
            Config::set("database.connections.{$connection}.password", $validated['db_password'] ?? '');
            DB::purge($connection);
            DB::reconnect($connection);

            // 3. Run migrations
            Artisan::call('migrate', ['--force' => true]);

            // 4. Seed initial data (COA, Payment Methods, Expense Types, Docs, Equipment, Admin)
            $seeder = new InitialDataSeeder();
            $seeder->run([
                'travel_name' => $validated['travel_name'],
                'admin_name' => $validated['admin_name'],
                'admin_email' => $validated['admin_email'],
                'admin_password' => $validated['admin_password'],
            ]);

            // 5. Pastikan symlink storage/public tersedia & bersihkan cache
            try {
                if (! file_exists(public_path('storage'))) {
                    Artisan::call('storage:link');
                }
                Artisan::call('optimize:clear');
            } catch (Throwable) {
                // Abaikan jika symlink sudah ada atau tidak didukung host
            }

            // 6. Log installation activity
            $admin = \App\Models\User::where('email', $validated['admin_email'])->first();
            ActivityLogger::log(
                action: 'install',
                module: 'system',
                description: 'Instalasi awal HaramainOS dan inisiasi database berhasil dilakukan.',
                userId: $admin?->id
            );

            // 6. Create lock file
            file_put_contents(storage_path('installed'), json_encode([
                'installed_at' => now()->toIso8601String(),
                'app_name' => $validated['travel_name'],
            ], JSON_PRETTY_PRINT));

            return redirect()->route('login')
                ->with('success', 'Instalasi berhasil! Database, COA, dan akun Admin sudah siap. Silakan login.');
        } catch (Throwable $e) {
            return back()
                ->withInput($request->except('db_password', 'admin_password', 'admin_password_confirmation'))
                ->with('error', 'Terjadi kesalahan saat instalasi: ' . $e->getMessage());
        }
    }

    protected function checkRequirements(): array
    {
        $extensions = ['pdo_mysql', 'mbstring', 'fileinfo', 'openssl', 'tokenizer', 'ctype', 'json', 'xml'];
        $extStatus = [];
        foreach ($extensions as $ext) {
            $extStatus[$ext] = extension_loaded($ext);
        }

        $paths = [
            'storage' => storage_path(),
            'storage/framework' => storage_path('framework'),
            'storage/logs' => storage_path('logs'),
            'bootstrap/cache' => base_path('bootstrap/cache'),
        ];
        $permStatus = [];
        foreach ($paths as $label => $path) {
            $permStatus[$label] = is_dir($path) && is_writable($path);
        }

        return [
            'php_version' => PHP_VERSION,
            'php_ok' => version_compare(PHP_VERSION, '8.2.0', '>='),
            'extensions' => $extStatus,
            'permissions' => $permStatus,
        ];
    }
}

