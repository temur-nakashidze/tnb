<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    File::deleteDirectory(storage_path('backups'));
});

test('backup:run creates a dated database backup and private-files mirror', function () {
    Storage::disk('local')->put('client-photos/private.jpg', 'image-data');

    $exitCode = Artisan::call('backup:run');

    expect($exitCode)->toBe(0);

    $backupDirs = File::directories(storage_path('backups'));
    expect($backupDirs)->toHaveCount(1);

    $backupDir = $backupDirs[0];
    expect(File::exists($backupDir.'/database/database.sqlite'))->toBeTrue();
    expect(File::exists($backupDir.'/private-files/client-photos/private.jpg'))->toBeTrue();
});

test('backup:run produces a restorable sqlite copy', function () {
    Artisan::call('backup:run');

    $backupDir = File::directories(storage_path('backups'))[0];
    $restoreCopy = storage_path('backups/restore-test.sqlite');
    File::copy($backupDir.'/database/database.sqlite', $restoreCopy);

    $sqlite = new SQLite3($restoreCopy);
    $tables = $sqlite->querySingle("SELECT count(*) FROM sqlite_master WHERE type='table'");
    $sqlite->close();

    expect($tables)->toBeGreaterThan(0);

    File::delete($restoreCopy);
});

test('backup:run prunes backups older than retention days', function () {
    File::ensureDirectoryExists(storage_path('backups/2020-01-01_00-00-00/database'));
    File::put(storage_path('backups/2020-01-01_00-00-00/database/database.sqlite'), 'old');

    Artisan::call('backup:run --retention=7');

    expect(File::exists(storage_path('backups/2020-01-01_00-00-00')))->toBeFalse();
    expect(File::directories(storage_path('backups')))->toHaveCount(1);
});
