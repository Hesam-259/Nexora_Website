<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BackupCommand extends Command
{
    protected $signature = 'nexora:backup {--keep=14 : Number of backup archives to keep}';

    protected $description = 'Create a verified backup archive of the database dump and storage folders';

    public function handle(): int
    {
        if (! class_exists(\ZipArchive::class)) {
            $this->error('PHP ZipArchive extension is not available. Backup was not created.');

            return self::FAILURE;
        }

        $dir = storage_path('app/backups');
        if (! is_dir($dir) && ! mkdir($dir, 0750, true) && ! is_dir($dir)) {
            $this->error('Could not create backup directory: '.$dir);

            return self::FAILURE;
        }
        $stamp = now()->format('Ymd-His').'-'.strtolower(Str::random(4));
        $archivePath = $dir.'/nexora-backup-'.$stamp.'.zip';
        $sqlFile = $dir.'/database-'.$stamp.'.sql';
        $cleanup = [];

        try {
            $connection = config('database.default');
            $dbEntry = null;
            if ($connection === 'sqlite') {
                $dbPath = config('database.connections.sqlite.database');
                if (! $dbPath || $dbPath === ':memory:' || ! is_file($dbPath) || filesize($dbPath) === 0) {
                    $this->error('SQLite database file is missing or empty. Backup was not created.');

                    return self::FAILURE;
                }
                $dbEntry = 'database.sqlite';
                $dbSource = $dbPath;
            } else {
                $dump = $this->dumpMysql($sqlFile);
                if (! $dump['ok']) {
                    $this->error($dump['message'].' Backup was not created.');

                    return self::FAILURE;
                }
                $cleanup[] = $sqlFile;
                $dbEntry = 'database.sql';
                $dbSource = $sqlFile;
            }

            $zip = new \ZipArchive;
            if ($zip->open($archivePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                $this->error('Could not create backup archive.');

                return self::FAILURE;
            }
            $zip->addFile($dbSource, $dbEntry);
            foreach (['app/public', 'app/private'] as $folder) {
                $base = storage_path($folder);
                if (! is_dir($base)) {
                    continue;
                }
                $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
                foreach ($iterator as $file) {
                    if ($file->isFile() && $file->getFilename() !== '.gitignore') {
                        $relative = ltrim(str_replace($base, '', $file->getPathname()), DIRECTORY_SEPARATOR);
                        $zip->addFile($file->getPathname(), $folder.'/'.$relative);
                    }
                }
            }
            if (! $zip->close()) {
                @unlink($archivePath);
                $this->error('Could not finalize backup archive.');

                return self::FAILURE;
            }

            // Verify the archive contains a non-empty database backup.
            $verify = new \ZipArchive;
            if ($verify->open($archivePath) !== true) {
                @unlink($archivePath);
                $this->error('Backup archive verification failed.');

                return self::FAILURE;
            }
            $stat = $verify->statName($dbEntry);
            $verify->close();
            if (! $stat || (int) ($stat['size'] ?? 0) <= 0) {
                @unlink($archivePath);
                $this->error('Backup archive does not contain a valid database backup.');

                return self::FAILURE;
            }

            // Backup archives contain customer data: keep them readable only by the PHP user/group.
            @chmod($archivePath, 0640);
            $checksum = hash_file('sha256', $archivePath);
            $this->info('Backup created: '.$archivePath.' ('.number_format(filesize($archivePath) / 1024, 1).' KB, SHA-256: '.$checksum.')');

            // Rotate old backups only after a verified success.
            $keep = max(1, (int) $this->option('keep'));
            $files = glob($dir.'/nexora-backup-*.zip') ?: [];
            rsort($files);
            foreach (array_slice($files, $keep) as $old) {
                @unlink($old);
            }

            return self::SUCCESS;
        } catch (\Throwable $e) {
            @unlink($archivePath);
            Log::error('Backup failed: '.$e->getMessage());
            $this->error('Backup failed: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            foreach ($cleanup as $file) {
                @unlink($file);
            }
        }
    }

    /** @return array{ok: bool, message: string} */
    private function dumpMysql(string $output): array
    {
        if (! function_exists('proc_open')) {
            return ['ok' => false, 'message' => 'proc_open() is disabled on this host; use your hosting control panel database backup instead.'];
        }
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        if (in_array('proc_open', $disabled, true)) {
            return ['ok' => false, 'message' => 'proc_open() is disabled on this host; use your hosting control panel database backup instead.'];
        }

        $binary = null;
        foreach (['/usr/bin/mysqldump', '/usr/local/bin/mysqldump', '/usr/local/mysql/bin/mysqldump'] as $candidate) {
            if (is_executable($candidate)) {
                $binary = $candidate;
                break;
            }
        }
        if ($binary === null) {
            return ['ok' => false, 'message' => 'mysqldump was not found on this server. Export the database from your hosting control panel, or run the app on a host with mysqldump available.'];
        }

        $cfg = config('database.connections.mysql');
        if (empty($cfg['database'])) {
            return ['ok' => false, 'message' => 'MySQL database name is not configured.'];
        }
        $args = [
            $binary,
            '-h', (string) ($cfg['host'] ?? '127.0.0.1'),
            '-P', (string) ($cfg['port'] ?? '3306'),
            '-u', (string) ($cfg['username'] ?? ''),
            '--single-transaction', '--routines', '--triggers', '--default-character-set=utf8mb4',
            (string) $cfg['database'],
        ];
        // Password is passed via environment, never as a command-line argument.
        $env = [];
        foreach (getenv() as $key => $value) {
            $env[$key] = $value;
        }
        if (! empty($cfg['password'])) {
            $env['MYSQL_PWD'] = (string) $cfg['password'];
        }
        $errFile = $output.'.err';
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', $output, 'w'],
            2 => ['file', $errFile, 'w'],
        ];
        $process = @proc_open($args, $descriptors, $pipes, null, $env);
        if (! is_resource($process)) {
            return ['ok' => false, 'message' => 'Could not start mysqldump process.'];
        }
        fclose($pipes[0]);
        $code = proc_close($process);
        $error = is_file($errFile) ? trim((string) file_get_contents($errFile)) : '';
        @unlink($errFile);

        if ($code !== 0 || ! is_file($output) || filesize($output) < 64) {
            @unlink($output);

            return ['ok' => false, 'message' => 'mysqldump failed (exit '.$code.').'.($error !== '' ? ' '.mb_substr($error, 0, 300) : '')];
        }

        return ['ok' => true, 'message' => ''];
    }
}
