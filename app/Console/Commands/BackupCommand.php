<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class BackupCommand extends Command
{
    protected $signature = 'nexora:backup {--keep=14 : Number of backup archives to keep}';

    protected $description = 'Create a backup archive of the database dump and the private/public storage folders';

    public function handle(): int
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $stamp = now()->format('Ymd-His');
        $archivePath = $dir.'/nexora-backup-'.$stamp.'.zip';

        $zip = new \ZipArchive();
        if ($zip->open($archivePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            $this->error('Could not create backup archive.');

            return self::FAILURE;
        }

        // 1. Database dump
        $sqlFile = $dir.'/database-'.$stamp.'.sql';
        $connection = config('database.default');
        if ($connection === 'sqlite') {
            $dbPath = config('database.connections.sqlite.database');
            if ($dbPath && is_file($dbPath)) {
                $zip->addFile($dbPath, 'database.sqlite');
            }
        } else {
            $this->dumpMysql($sqlFile);
            if (is_file($sqlFile)) {
                $zip->addFile($sqlFile, 'database.sql');
            }
        }

        // 2. Storage folders
        foreach (['app/public', 'app/private'] as $folder) {
            $base = storage_path($folder);
            if (! is_dir($base)) {
                continue;
            }
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $relative = str_replace($base.'/', '', $file->getPathname());
                    $zip->addFile($file->getPathname(), $folder.'/'.$relative);
                }
            }
        }
        $zip->close();
        @unlink($sqlFile);

        $this->info('Backup created: '.$archivePath.' ('.number_format(filesize($archivePath) / 1024, 1).' KB)');

        // 3. Rotate old backups
        $keep = max(1, (int) $this->option('keep'));
        $files = glob($dir.'/nexora-backup-*.zip') ?: [];
        rsort($files);
        foreach (array_slice($files, $keep) as $old) {
            @unlink($old);
        }

        return self::SUCCESS;
    }

    private function dumpMysql(string $output): void
    {
        $cfg = config('database.connections.mysql');
        $user = escapeshellarg((string) $cfg['username']);
        $pass = $cfg['password'] !== '' && $cfg['password'] !== null ? ' -p'.escapeshellarg((string) $cfg['password']) : '';
        $host = escapeshellarg((string) $cfg['host']);
        $port = escapeshellarg((string) $cfg['port']);
        $db = escapeshellarg((string) $cfg['database']);
        $cmd = "mysqldump -h {$host} -P {$port} -u {$user}{$pass} --single-transaction --routines --triggers {$db} > ".escapeshellarg($output).' 2>/dev/null';
        @exec($cmd, $out, $code);
        if ($code !== 0 || ! is_file($output) || filesize($output) === 0) {
            $this->warn('mysqldump is not available on this server. The archive contains storage files only. See BACKUP-RESTORE.md for cPanel backup alternatives.');
        }
    }
}
