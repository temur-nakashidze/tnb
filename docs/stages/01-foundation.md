# Stage 1 — Foundation

Rules: single operator, no registration; en/ka for all UI text; EUR only; timezone explicit; styling via CSS variables (the design system is chosen separately).

## 1.1 Single-operator authentication

Build: login/logout, password change, an artisan command to create the operator (no hardcoded credentials), all routes behind auth, no registration route.
Done when: unauthenticated access redirects to login; tests cover login, logout, protected routes, no registration.

## 1.2 Localisation en/ka

Build: `lang/en` and `lang/ka` structure by area, language switch persisted in `users.locale`, locale middleware, a test that fails when a key exists in one language and not the other.
Done when: switching language changes the UI and survives a new session.

## 1.3 Money, currency and timezone

Build: `settings` table; Money value object/cast (decimal-safe, currency code, EUR only active); localised formatting helpers; timezone setting (default `Europe/Berlin`); UTC storage with local display helpers.
Create only the enums needed now (e.g. `Currency`). Ask before adding a decimal/money package.
Done when: tests cover rounding, addition, formatting en/ka, and timezone conversion.

## 1.4 App shell and shared UI states

Build: base layout, navigation to the 10 areas (Dashboard, Calendar/Appointments, Clients, Services, Inventory, Purchases, Suppliers, Finance, Reports, Settings) with placeholder pages, language switch in the top bar, toast component, confirm-dialog component, empty-state and loading-state components, validation message pattern. Responsive: sidebar collapses on mobile.
Done when: all nav links resolve, shell works on desktop and phone width, no hardcoded colours.

## 1.5 Settings page

Build: language, timezone, password change, a backup-info section that only shows facts the system really knows (no fake "backup OK").
Done when: changes persist and are tested.
