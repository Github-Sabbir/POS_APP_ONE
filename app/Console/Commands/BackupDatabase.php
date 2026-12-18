<?php
namespace App\Console\Commands;
use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;
class BackupDatabase extends Command
{
    protected $signature='pos:backup-database';
    protected $description='Create a private, checksum-verified SQL database backup';
    public function handle(DatabaseBackupService $backups): int
    {
        try { $result=$backups->create('automatic',null); $this->info('Database backup completed: '.$result['filename'].' ('.$result['size_bytes'].' bytes)'); return self::SUCCESS; }
        catch(\Throwable $e){$this->error('Database backup failed: '.$e->getMessage());return self::FAILURE;}
    }
}
