<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Process\Process;

class AppUpdateService
{
    protected string $branch = 'main';

    public function getStatus(): array
    {
        $commitHash = $this->runGit(['rev-parse', '--short', 'HEAD']);
        $commitDate = $this->runGit(['log', '-1', '--format=%ci']);
        $branch = $this->detectBranch();
        $pendingMigrations = $this->getPendingMigrations();

        $appVersion = (string) config('app.version', '1.0.0');
        $buildCode = $commitHash['ok'] && $commitHash['output'] !== ''
            ? strtoupper($commitHash['output'])
            : 'LOCAL';

        return [
            'version' => $appVersion,
            'build_code' => $buildCode,
            'build_date' => $commitDate['ok'] && $commitDate['output'] !== ''
                ? \Carbon\Carbon::parse($commitDate['output'])->format('d M Y H:i')
                : '-',
            'channel' => $branch,
            'pending_migrations_count' => count($pendingMigrations),
            'pending_migrations' => $pendingMigrations,
            'last_checked_at' => Setting::getValue('system_update_last_checked_at', ''),
            'last_updated_at' => Setting::getValue('system_update_last_updated_at', ''),
            'repo_ready' => $commitHash['ok'] && $commitHash['output'] !== '',
        ];
    }

    public function checkForUpdates(): array
    {
        $branch = $this->detectBranch();
        $status = $this->getStatus();

        $fetch = $this->runGit(['fetch', 'origin', $branch], 45);
        Setting::setValue('system_update_last_checked_at', now()->format('d M Y H:i'));

        if (! $fetch['ok']) {
            $errMsg = str_contains(strtolower($fetch['output']), 'proc_open')
                ? 'Fungsi PHP proc_open masih dinonaktifkan di server. Hapus proc_open dari Disabled functions pada pengaturan PHP server.'
                : 'Tidak dapat terhubung ke Server Pembaruan HaramainOS saat ini. Periksa koneksi internet atau izin folder server Anda.';

            return [
                'ok' => false,
                'has_update' => false,
                'behind_count' => 0,
                'pending_migrations_count' => $status['pending_migrations_count'],
                'changelog' => [],
                'status' => $this->getStatus(),
                'message' => $errMsg,
            ];
        }

        // Cek apakah lokal sudah punya commit HEAD atau belum
        $hasLocalHead = $this->runGit(['rev-parse', '--verify', 'HEAD'])['ok'];
        $remoteRef = "origin/{$branch}";
        $hasRemoteRef = $this->runGit(['rev-parse', '--verify', $remoteRef])['ok'];

        if (! $hasRemoteRef) {
            return [
                'ok' => true,
                'has_update' => false,
                'behind_count' => 0,
                'pending_migrations_count' => $status['pending_migrations_count'],
                'changelog' => [],
                'status' => $this->getStatus(),
                'message' => 'Belum ada rilis pembaruan pada kanal sistem saat ini.',
            ];
        }

        if (! $hasLocalHead) {
            $remoteLog = $this->runGit(['log', $remoteRef, '--pretty=format:%h|%cs|%s', '-n', '5']);
            $changelog = $this->parseChangelog($remoteLog['output']);

            return [
                'ok' => true,
                'has_update' => count($changelog) > 0,
                'behind_count' => count($changelog),
                'pending_migrations_count' => $status['pending_migrations_count'],
                'changelog' => $changelog,
                'status' => $this->getStatus(),
                'message' => count($changelog) > 0
                    ? 'Tersedia versi rilis baru dari Server Pembaruan HaramainOS.'
                    : 'Aplikasi HaramainOS Anda sudah menggunakan versi terbaru.',
            ];
        }

        $countRes = $this->runGit(['rev-list', '--count', "HEAD..{$remoteRef}"]);
        $behindCount = $countRes['ok'] ? (int) trim($countRes['output']) : 0;

        $changelog = [];
        if ($behindCount > 0) {
            $logRes = $this->runGit(['log', "HEAD..{$remoteRef}", '--pretty=format:%h|%cs|%s', '-n', '10']);
            $changelog = $this->parseChangelog($logRes['output']);
        }

        $hasUpdate = $behindCount > 0 || $status['pending_migrations_count'] > 0;
        $message = $behindCount > 0
            ? "Tersedia {$behindCount} pembaruan baru dari Server HaramainOS."
            : ($status['pending_migrations_count'] > 0
                ? "Aplikasi sudah versi terbaru, namun terdapat {$status['pending_migrations_count']} penyesuaian struktur database yang siap diterapkan."
                : 'Aplikasi HaramainOS dan struktur database Anda sudah menggunakan versi terbaru.');

        return [
            'ok' => true,
            'has_update' => $hasUpdate,
            'behind_count' => $behindCount,
            'pending_migrations_count' => $status['pending_migrations_count'],
            'changelog' => $changelog,
            'status' => $this->getStatus(),
            'message' => $message,
        ];
    }

    public function applyUpdate(): array
    {
        $steps = [];
        $branch = $this->detectBranch();

        // Langkah 1: Tarik pembaruan aplikasi dari server rilis
        $hasLocalHead = $this->runGit(['rev-parse', '--verify', 'HEAD'])['ok'];
        if (! $hasLocalHead) {
            $steps[] = [
                'title' => 'Pembaruan Berkas Aplikasi',
                'status' => 'skipped',
                'detail' => 'Instalasi lokal belum tersambung ke riwayat rilis awal. Melanjutkan ke penyesuaian database.',
            ];
        } else {
            $pull = $this->runGit(['pull', '--ff-only', 'origin', $branch], 90);
            if (! $pull['ok']) {
                $steps[] = [
                    'title' => 'Pembaruan Berkas Aplikasi',
                    'status' => 'failed',
                    'detail' => 'Gagal menarik pembaruan otomatis karena ada perubahan berkas lokal atau koneksi terputus. Silakan hubungi tim teknis.',
                ];

                return [
                    'ok' => false,
                    'message' => 'Pembaruan berkas aplikasi terhenti. Database tidak diubah.',
                    'steps' => $steps,
                    'status' => $this->getStatus(),
                ];
            }

            $alreadyUpToDate = str_contains(strtolower($pull['output']), 'already up to date');
            $steps[] = [
                'title' => 'Pembaruan Berkas Aplikasi',
                'status' => 'done',
                'detail' => $alreadyUpToDate
                    ? 'Berkas aplikasi sudah menggunakan versi terbaru.'
                    : 'Berkas aplikasi berhasil diperbarui ke versi terbaru.',
            ];
        }

        // Langkah 2: Penyesuaian struktur database otomatis (jika ada migrasi baru)
        try {
            $pendingBefore = $this->getPendingMigrations();
            if (count($pendingBefore) > 0) {
                Artisan::call('migrate', ['--force' => true]);
                $steps[] = [
                    'title' => 'Penyesuaian Struktur Database',
                    'status' => 'done',
                    'detail' => count($pendingBefore) . ' penyesuaian struktur database berhasil diterapkan.',
                ];
            } else {
                $steps[] = [
                    'title' => 'Penyesuaian Struktur Database',
                    'status' => 'skipped',
                    'detail' => 'Struktur database sudah sesuai, tidak ada perubahan tabel baru.',
                ];
            }
        } catch (\Throwable $e) {
            $steps[] = [
                'title' => 'Penyesuaian Struktur Database',
                'status' => 'failed',
                'detail' => 'Terjadi kendala saat penyesuaian database: ' . $e->getMessage(),
            ];

            return [
                'ok' => false,
                'message' => 'Penyesuaian database gagal diterapkan.',
                'steps' => $steps,
                'status' => $this->getStatus(),
            ];
        }

        // Langkah 3: Bersihkan cache konfigurasi, route, dan tampilan
        try {
            Artisan::call('optimize:clear');
            $steps[] = [
                'title' => 'Optimalisasi & Pembersihan Cache',
                'status' => 'done',
                'detail' => 'Cache sistem berhasil disegarkan.',
            ];
        } catch (\Throwable $e) {
            $steps[] = [
                'title' => 'Optimalisasi & Pembersihan Cache',
                'status' => 'skipped',
                'detail' => 'Pembersihan cache dilewati.',
            ];
        }

        Setting::setValue('system_update_last_updated_at', now()->format('d M Y H:i'));
        Setting::setValue('system_update_last_checked_at', now()->format('d M Y H:i'));

        ActivityLogger::log(
            action: 'update',
            module: 'system_update',
            description: 'Menjalankan Pembaruan Sistem HaramainOS & penyesuaian struktur database.'
        );

        return [
            'ok' => true,
            'message' => 'Pembaruan sistem HaramainOS berhasil diselesaikan.',
            'steps' => $steps,
            'status' => $this->getStatus(),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function getPendingMigrations(): array
    {
        try {
            $migrator = app('migrator');
            $files = $migrator->getMigrationFiles([database_path('migrations')]);
            $ran = $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [];

            return array_values(array_diff(array_keys($files), $ran));
        } catch (\Throwable $e) {
            return [];
        }
    }

    protected function detectBranch(): string
    {
        $res = $this->runGit(['rev-parse', '--abbrev-ref', 'HEAD']);
        $b = $res['ok'] ? trim($res['output']) : '';

        return ($b !== '' && $b !== 'HEAD') ? $b : $this->branch;
    }

    /**
     * @return array<int, array{code: string, date: string, summary: string}>
     */
    protected function parseChangelog(string $raw): array
    {
        $items = [];
        foreach (preg_split('/\r?\n/', trim($raw)) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $parts = explode('|', $line, 3);
            if (count($parts) === 3) {
                $items[] = [
                    'code' => strtoupper(trim($parts[0])),
                    'date' => trim($parts[1]),
                    'summary' => trim($parts[2]),
                ];
            }
        }

        return $items;
    }

    /**
     * @param array<int, string> $args
     * @return array{ok: bool, output: string}
     */
    protected function runGit(array $args, int $timeout = 15): array
    {
        try {
            $basePath = str_replace('\\', '/', base_path());
            $cmd = array_merge(['git', '-c', "safe.directory={$basePath}"], $args);
            $env = null;
            if (DIRECTORY_SEPARATOR === '/') {
                $env = [
                    'HOME' => storage_path('framework/cache'),
                    'PATH' => '/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin:' . (getenv('PATH') ?: ''),
                ];
            }
            $process = new Process($cmd, base_path(), $env);
            $process->setTimeout($timeout);
            $process->run();

            return [
                'ok' => $process->isSuccessful(),
                'output' => trim($process->getOutput() ?: $process->getErrorOutput()),
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'output' => $e->getMessage(),
            ];
        }
    }
}

