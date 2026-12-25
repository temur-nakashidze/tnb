# Security review

## Findings

No concrete security findings identified in the reviewed authentication, route, upload, and private photo-download paths.

## Checks

- Application routes are grouped behind `auth` middleware (`routes/web.php:7`). Laravel 13 authentication docs recommend `auth` middleware to protect authenticated routes; verified with Laravel Boost documentation search.
- Photo download remains authenticated, verifies the requested photo belongs to the bound client, and streams from the `local` disk (`routes/web.php:13`; `app/Http/Controllers/ClientPhotoController.php:12-24`).
- Photo upload validates image content, allowed MIME types, and a 10 MB maximum (`app/Actions/Clients/UploadClientPhoto.php:42-52`). Laravel 13 upload validation guidance was checked with Laravel Boost documentation search.
- Login has a five-attempts-per-minute limiter keyed by normalized username and IP (`app/Providers/FortifyServiceProvider.php:79-83`).
- Public registration is not enabled in the configured Fortify feature list (`config/fortify.php:163-174`).

This is a scoped review of these paths, not a penetration test.
