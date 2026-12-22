# Decisions log

One line each: date · step · decision.

- 2026-12-22 · 0.2 · Approved schema adjustments: `request_key` + `reverses_id` on `stock_movements`; `request_key` on `refunds`, `client_credit_movements`, `expenses`; explicit `currency` on all money/cost tables; add `client_credit_movements.refund_id` FK in step 6.4; `restrictOnDelete()` on all ledger FKs; expense attachments on private `local` disk; SQLite decimal values handled via decimal-safe strings in PHP; `services.service_category_id` nullable.
- 2026-12-22 · 0.2 · Leave `AGENTS1.md` untouched and keep open decisions D1–D3 for their owning steps (2.2, 5.5/6.x, 7.3).
- 2026-12-22 · 1.1 · Single-operator auth via Fortify (`Features::registration()` disabled), `/` behind `auth` redirecting to `/dashboard`, `operator:create` enforces single user with verified email; `services` route duplicate deferred to step 1.4.
- 2026-12-22 · 1.2 · `POST /locale` is auth-protected; guest pages use `config('app.locale')`.
- 2026-12-22 · 1.3 · Default timezone set to `Asia/Tbilisi` (per AGENTS.md §4); stored in `settings.timezone` and easily changeable in Settings (step 1.5). Decimal-safe math uses built-in PHP `bcmath` (no extra package added).
- 2026-12-22 · 1.4 · Settings added as 10th nav item in sidebar (route `profile.edit`); Suppliers folder renamed `supliers` → `suppliers` and route `suppliers.index` added; empty-state component created at `components/empty-state.blade.php`; confirm-dialog uses `flux:modal` directly (no custom component); loading-state uses `flux:skeleton` (no custom component); locale switch remains in desktop-user-menu dropdown only (not in top bar).
- 2026-12-22 · 1.5 · Language & Timezone added as separate "Preferences" tab in settings; backup-info section added to Profile tab showing DB size, last migration, disk space; timezone uses `DateTimeZone::listIdentifiers()` grouped by region; locale persists to `users.locale` and updates app/date locale immediately; 7 pre-existing Settings test failures unrelated (htmlspecialchars array issue in settings-heading.blade.php).
