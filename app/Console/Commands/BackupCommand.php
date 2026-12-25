<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

#[Signature('backup:run {--retention=7 : Number of days of database backups to keep}')]
#[Description('Create a dated backup of the SQLite database and private uploaded files')]
class BackupCommand extends Command
{
    public function handle(): int
    {
        $retention = (int) $this->option('retention');
        $stamp = now()->format('Y-m-d_H-i-s');
        $backupDir = storage_path('backups/'.$stamp);

        $dbPath = database_path('database.sqlite');
        $dbBackupDir = $backupDir.'/database';
        File::ensureDirectoryExists($dbBackupDir);
        File::copy($dbPath, $dbBackupDir.'/database.sqlite');

        $privateDisk = Storage::disk('local');
        $privateRoot = $privateDisk->path('/');
        $filesBackupDir = $backupDir.'/private-files';
        File::ensureDirectoryExists($filesBackupDir);
        $this->copyDirectory($privateRoot, $filesBackupDir);

        $this->pruneOldBackups($retention);

        $this->components->info("Backup created at {$backupDir}.");
        $this->components->info("Database: {$dbBackupDir}/database.sqlite");
        $this->components->info("Private files: {$filesBackupDir}");

        return self::SUCCESS;
    }

    protected function copyDirectory(string $source, string $destination): void
    {
        if (! is_dir($source)) {
            return;
        }

        File::ensureDirectoryExists($destination);

        foreach (File::allFiles($source) as $file) {
            $relative = $file->getRelativePathName();
            File::ensureDirectoryExists(dirname($destination.'/'.$relative));
            File::copy($file->getPathname(), $destination.'/'.$relative);
        }

        foreach (File::allDirectories($source) as $directory) {
            $relative = str_replace($source.'/', '', $directory);
            $this->copyDirectory($directory, $destination.'/'.$relative);
        }
    }

    protected function pruneOldBackups(int $retentionDays): void
    {
        $dbBackupsDir = storage_path('backups');
        if (! is_dir($dbBackupsDir)) {
            return;
        }

        $cutoff = now()->subDays($retentionDays);

        foreach (File::directories($dbBackupsDir) as $backupDir) {
            $name = basename($backupDir);
            $date = \DateTime::createFromFormat('Y-m-d_H-i-s', $name);

            if ($date && $date < $cutoff) {
                File::deleteDirectory($backupDir);
            }
        }
    }
}
