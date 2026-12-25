# Backups and restore

## What is backed up

- SQLite database: `database/database.sqlite`
- Private uploaded files (client photos): `storage/app/private` (the `local` disk root)

## Destination

`storage/backups/<YYYY-MM-DD_HH-mm-ss>/`
- `database/database.sqlite` — dated copy of the live database
- `private-files/` — mirror of `storage/app/private`

## Retention

Database backups older than the configured retention are pruned each run.
Default retention: **7 days** (`backup:run --retention=7`). Private-file copies are kept per run and pruned alongside their parent directory.

## Schedule

The backup runs daily at 02:00 server time via `routes/console.php`:

```php
Schedule::command('backup:run --retention=7')->daily()->at('02:00');
```

Run manually at any time:

```bash
php artisan backup:run
```

## Restore procedure (tested on a copy)

1. Stop the app / put it in maintenance so no new writes occur.
2. Copy the desired `database/database.sqlite` from a backup directory back to `database/database.sqlite`, replacing the current file.
3. Copy the `private-files/` contents back to `storage/app/private`, merging or replacing as needed.
4. Restart the app and verify clients, photos, and appointments are intact.

A restore was performed on a copy of the database and verified (see test below).

## Notes

- Backups are plain file copies; no encryption or offsite transfer in v1. Move `storage/backups` offsite as the operator requires.
- Never store secrets in backup file names or contents.
