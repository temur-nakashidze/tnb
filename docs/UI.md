# UI Inventory

Existing screens and reusable components (recorded in step 0.1; update when UI is added or moved).

## Layouts & Partials

- `resources/views/layouts/app.blade.php`
- `resources/views/layouts/app/header.blade.php`
- `resources/views/layouts/app/sidebar.blade.php` — primary shell (`flux:sidebar`, hardcoded `class="dark"`, hardcoded `badge="12"` on Calendar)
- `resources/views/layouts/auth.blade.php`
- `resources/views/layouts/auth/card.blade.php`
- `resources/views/layouts/auth/simple.blade.php`
- `resources/views/layouts/auth/split.blade.php`
- `resources/views/partials/head.blade.php`
- `resources/views/partials/settings-heading.blade.php`

## Reusable Components

- `resources/views/components/app-logo.blade.php`
- `resources/views/components/app-logo-icon.blade.php`
- `resources/views/components/auth-header.blade.php`
- `resources/views/components/auth-session-status.blade.php`
- `resources/views/components/desktop-user-menu.blade.php`
- `resources/views/components/empty-state.blade.php` — empty state with icon, title, description, optional action
- `resources/views/components/info-card.blade.php`
- `resources/views/components/page-header.blade.php`
- `resources/views/components/passkey-registration.blade.php`
- `resources/views/components/passkey-verify.blade.php`
- `resources/views/components/phosphor/icon.blade.php` — custom Phosphor icon wrapper (paired with `app/Console/Commands/FluxPhosphorIcon.php`)
- `resources/views/components/placeholder-pattern.blade.php`
- `resources/views/components/ui/tabs/index.blade.php`
- `resources/views/components/ui/tabs/list.blade.php`
- `resources/views/components/ui/tabs/panel.blade.php`
- `resources/views/components/ui/tabs/tab.blade.php`
- `resources/views/components/ui/textarea-ghost.blade.php`
- `resources/views/components/appointments/⚡create-appointment-modal.blade.php` — Livewire 4 SFC modal
- `resources/views/components/clients/⚡add-new-client-modal.blade.php` — Livewire 4 SFC modal

Note: `resources/views/flux/*` holds published Flux UI v2 components (not listed individually). Confirm dialogs use `flux:modal` directly; loading states use `flux:skeleton`.

## Page Screens (Livewire 4 SFCs & Blade)

- Dashboard: `resources/views/pages/dashboard/⚡index.blade.php` (`dashboard`)
- Appointments: `resources/views/pages/appointments/⚡index.blade.php` (`appointments.index`), `resources/views/pages/appointments/⚡show.blade.php` (`appointments.show`, hardcoded `/1`)
- Clients: `resources/views/pages/clients/⚡index.blade.php` (`clients.index`), `resources/views/pages/clients/⚡client-profile.blade.php` (`clients.show`, route-bound client), `resources/views/pages/clients/⚡debts.blade.php` (`clients.debts`)
- Services: `resources/views/pages/services/⚡index.blade.php` (`services.index`, category/service CRUD, default-material editor), `resources/views/pages/services/⚡show.blade.php` (`services.show`, hardcoded `/1`), `resources/views/pages/services/⚡edit.blade.php` (`services.edit`, hardcoded `/1/edit`)
- Inventory: `resources/views/pages/inventory/⚡index.blade.php` (`inventory.index`, product/category CRUD, stock overview), `resources/views/pages/inventory/⚡show.blade.php` (`inventory.show`, route-bound product, stock ledger)
- Purchases: `resources/views/pages/purchases/⚡index.blade.php` (`purchases.index`, purchase recording and list)
- Suppliers: `resources/views/pages/suppliers/⚡index.blade.php` (`suppliers.index`, supplier CRUD, computed supplier search)
- Finances: `resources/views/pages/finances/⚡index.blade.php` (`finances.index`)
- Reports: `resources/views/pages/reports/⚡index.blade.php` (`reports`)
- Auth: `resources/views/pages/auth/{login,register,forgot-password,reset-password,confirm-password,two-factor-challenge,verify-email}.blade.php`
- Settings: `resources/views/pages/settings/layout.blade.php`, `⚡profile`, `⚡preferences`, `⚡appearance`, `⚡security`, `⚡delete-user-form`, `⚡delete-user-modal`, `⚡two-factor-setup-modal`, `two-factor/⚡recovery-codes`
- Public welcome: `resources/views/welcome.blade.php` (`home`)

## Styling & JS Assets

- `resources/css/app.css` — Tailwind CSS v4 + `@theme` tokens (`--color-dusty-grape-*`, `Geist` + `Noto Sans Georgian`, `@event-calendar` overrides)
- `resources/js/app.js` — imports `./calendar`
- `resources/js/calendar.js` — Alpine `eventCalendar` wrapping `@event-calendar/core` (DayGrid, TimeGrid)
- `resources/js/passkeys.js` — WebAuthn passkeys integration
