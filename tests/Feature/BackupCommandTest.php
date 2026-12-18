<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackupCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_backup_fails_when_database_is_missing_instead_of_reporting_success(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => '/nonexistent/nexora-missing.sqlite']);

        $this->artisan('nexora:backup')
            ->expectsOutputToContain('Backup was not created')
            ->assertFailed();
    }

    public function test_sqlite_backup_archive_contains_a_valid_non_empty_database(): void
    {
        $tmp = sys_get_temp_dir().'/nexora-test-'.uniqid().'.sqlite';
        file_put_contents($tmp, str_repeat('sqlite-test-data-', 100));
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $tmp]);
        $dir = storage_path('app/backups');
        $before = glob($dir.'/nexora-backup-*.zip') ?: [];

        try {
            $this->artisan('nexora:backup --keep=2')->assertSuccessful();
            $after = glob($dir.'/nexora-backup-*.zip') ?: [];
            $new = array_values(array_diff($after, $before));
            $this->assertNotEmpty($new);
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($new[0]) === true);
            $stat = $zip->statName('database.sqlite');
            $this->assertNotFalse($stat);
            $this->assertGreaterThan(0, $stat['size']);
            $zip->close();
            @unlink($new[0]);
        } finally {
            @unlink($tmp);
        }
    }
}
