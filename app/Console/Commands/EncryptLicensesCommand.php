<?php

namespace App\Console\Commands;

use App\Models\License;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class EncryptLicensesCommand extends Command
{
    protected $signature = 'nexora:encrypt-licenses {--dry-run : Report legacy rows without changing them}';

    protected $description = 'Encrypt legacy plaintext license keys at rest and backfill their lookup hashes';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $scanned = 0;
        $updated = 0;

        License::whereNotNull('license_key')
            ->where('license_key', 'not like', 'enc:%')
            ->orderBy('id')
            ->chunkById(200, function ($licenses) use ($dryRun, &$scanned, &$updated) {
                foreach ($licenses as $license) {
                    $scanned++;
                    if ($dryRun) {
                        continue;
                    }
                    $plain = strtoupper(trim((string) $license->getRawOriginal('license_key')));
                    if ($plain === '') {
                        continue;
                    }
                    $license->license_key = $plain; // setter encrypts and writes the hash
                    $license->timestamps = false;
                    $license->saveQuietly();
                    $updated++;
                }
            });

        if ($dryRun) {
            $this->info("Legacy plaintext license keys found: {$scanned}. No changes were made.");
        } else {
            $this->info("Legacy plaintext license keys encrypted: {$updated} of {$scanned} scanned.");
            Log::info('nexora:encrypt-licenses completed.', ['scanned' => $scanned, 'encrypted' => $updated]);
        }

        return self::SUCCESS;
    }
}
