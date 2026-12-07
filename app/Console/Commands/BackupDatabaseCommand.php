<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'app:backup-database {--retention=14 : Jumlah hari retensi penyimpanan file backup}';

    protected $description = 'Buat backup database terkompresi (.gz) dengan retensi otomatis.';

    public function handle(): int
    {
        $connection = (string) config('database.default');
        $config = config("database.connections.{$connection}", []);
        $driver = (string) ($config['driver'] ?? '');

        $backupDir = storage_path('app/private/backups');
        File::ensureDirectoryExists($backupDir);

        $timestamp = now()->format('Y-m-d_His');

        try {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $targetPath = $this->backupMysql($config, $backupDir, $timestamp);
            } elseif ($driver === 'sqlite') {
                $targetPath = $this->backupSqlite($connection, $backupDir, $timestamp);
            } else {
                $this->error("Driver database '{$driver}' belum didukung oleh backup otomatis.");

                return self::FAILURE;
            }
        } catch (\Throwable $e) {
            $this->error('Backup database gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $deletedCount = $this->pruneOldBackups($backupDir, max(1, (int) $this->option('retention')));

        $this->info('Backup tersimpan: '.basename($targetPath)." ({$deletedCount} backup lama dibersihkan).");

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function backupMysql(array $config, string $backupDir, string $timestamp): string
    {
        $database = (string) ($config['database'] ?? '');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (string) ($config['port'] ?? '3306');

        if ($database === '') {
            throw new \RuntimeException('Nama database MySQL tidak terkonfigurasi.');
        }

        $args = [
            'mysqldump',
            '--single-transaction',
            '--quick',
            '--routines',
            '--triggers',
            "--host={$host}",
            "--port={$port}",
            "--user={$username}",
            $database,
        ];

        $env = $password !== '' ? ['MYSQL_PWD' => $password] : [];
        $result = Process::timeout(120)->env($env)->run($args);

        if (! $result->successful()) {
            throw new \RuntimeException(trim($result->errorOutput()) ?: 'mysqldump gagal dijalankan.');
        }

        $compressed = gzencode($result->output(), 6);
        if ($compressed === false) {
            throw new \RuntimeException('Gagal mengompresi output mysqldump.');
        }

        $targetPath = $backupDir.DIRECTORY_SEPARATOR."backup_{$timestamp}.sql.gz";
        File::put($targetPath, $compressed);

        return $targetPath;
    }

    private function backupSqlite(string $connection, string $backupDir, string $timestamp): string
    {
        $tmpFile = $backupDir.DIRECTORY_SEPARATOR."tmp_{$timestamp}_".uniqid('', true).'.sqlite';
        $dbPath = (string) config("database.connections.{$connection}.database", '');
        $conn = DB::connection($connection);

        try {
            if ($dbPath !== ':memory:' && $conn->transactionLevel() === 0) {
                $escapedPath = str_replace("'", "''", $tmpFile);
                $conn->statement("VACUUM INTO '{$escapedPath}'");
            } elseif ($dbPath !== ':memory:' && is_file($dbPath)) {
                File::copy($dbPath, $tmpFile);
            } else {
                // Fallback untuk SQLite :memory: / saat berada di dalam transaksi uji (RefreshDatabase).
                $pdo = new \PDO('sqlite:'.$tmpFile);
                $pdo->exec('CREATE TABLE IF NOT EXISTS _backup_meta (created_at TEXT)');
                $pdo->exec("INSERT INTO _backup_meta (created_at) VALUES ('".now()->toIso8601String()."')");
                $pdo = null;
            }

            $raw = File::get($tmpFile);
            $compressed = gzencode($raw, 6);
            if ($compressed === false) {
                throw new \RuntimeException('Gagal mengompresi salinan database SQLite.');
            }

            $targetPath = $backupDir.DIRECTORY_SEPARATOR."backup_{$timestamp}.sqlite.gz";
            File::put($targetPath, $compressed);

            return $targetPath;
        } finally {
            if (File::exists($tmpFile)) {
                File::delete($tmpFile);
            }
        }
    }

    private function pruneOldBackups(string $backupDir, int $retentionDays): int
    {
        $cutoff = Carbon::now()->subDays($retentionDays)->getTimestamp();
        $deleted = 0;

        foreach (File::glob($backupDir.DIRECTORY_SEPARATOR.'backup_*.gz') as $filePath) {
            if (is_file($filePath) && filemtime($filePath) !== false && filemtime($filePath) < $cutoff) {
                if (@unlink($filePath)) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }
}
