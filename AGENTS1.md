# AGENTS.md — Aesthetic Practice Manager

> **Start of every session:** read this file, then `docs/stages/README.md`, then ONLY the current stage file named there. Do not read other stage files and do not re-scan the whole repo. Work on exactly one step, then stop for approval.

## 1. Overview

A private, single-operator web app for managing an aesthetic medicine practice (fillers, Botox, mesotherapy, biorevitalisation). The operator manually enters clients, appointments, procedures, products, purchases, supplier payments and client money, and wants a clear picture of balances and finances.

It is an **operational record-keeping tool**. It is not clinical decision support: never recommend treatments, dosages or medical decisions.

**Principles**

- One operator only. No roles, employees, multi-tenancy, public client accounts or online booking.
- Simple workflows and plain terminology over accounting complexity.
- Preserve financial and inventory history. Never silently overwrite or delete ledger records.
- Negative stock is allowed: warn, never block a service completion.
- No reminders or notifications in v1.
- Most of the UI is already built by the operator (see §3 “Existing UI”). Reuse it; keep styling restylable (CSS variables / design tokens, no hardcoded colours).

**Out of scope for v1:** Filament, employees, multi-tenancy, reminders, batch/expiry tracking, online booking, currency conversion, GEL, non-cash payment methods.

## 2. How the agent works

1. One approved **step** at a time. Steps are defined in `docs/stages/NN-*.md`; progress is tracked in `docs/stages/README.md`.
2. Before coding a step: post a short plan (max ~10 lines): files/tables touched, assumptions, open questions. Then code.
3. After coding: run the relevant tests, post the step report (template in `docs/stages/README.md`), mark the step "awaiting approval", **stop**. Do not start the next step until the operator writes `approved`.
4. Do not invent requirements. If a decision affects data integrity or workflow, ask one concise question; otherwise pick the simplest reversible option and log it in `docs/DECISIONS.md`.
5. Create only the migrations/tables the current step needs. Never scaffold the whole schema at once.
6. Do not add packages without explaining why. Do not remove existing features, dependencies or data.
7. Keep reports short. Do not restate this specification back.
8. Update migrations, factories, seeders, translations, tests and docs together when behaviour changes.
9. Financial and inventory integrity outrank convenience.

## 3. Stack and architecture

Laravel 13, Livewire 4, Tailwind CSS 4, PHP 8.5-compatible code, the project's existing relational database. **No Filament.** Inspect the repo first and follow its conventions where they do not conflict with this file.

**Existing UI — reuse first**

- Most views and components are already built. Before any UI work, find the existing screen or component for the current step and wire it to Actions/Queries.
- Do not rebuild, restyle or replace existing UI unless the step asks for it. Build only what is missing, following the existing components and design tokens.
- The calendar uses a Livewire and Flux UI backed by Laravel Zap schedules. Use Alpine for client-side interactions when useful; do not add a third-party calendar UI library.
- List the existing views/components you will reuse in the step plan.

**Code layout**

- `app/Actions` — use cases and all write operations; own business rules and transaction boundaries.
- `app/Queries` — read logic, filters, dashboard and report queries.
- `app/DTOs` — explicit transfer objects where useful. `app/Enums` — backed enums for finite states. `app/Models` — Eloquent only.
- Livewire components are thin: validate/normalise input, call Actions for writes and Queries for reads, hold UI state. **No business logic or ad-hoc queries in components.**
- Livewire frontend traits live in `app/Livewire/Concerns` (namespace `App\Livewire\Concerns`).
- Use DB transactions for multi-record writes: service completion + stock consumption; purchase + stock + payable; payments + credit application; refunds; cancel/delete with related records.
- Money and quantities: `decimal` columns and decimal-safe arithmetic only (no floats). Money columns have a `currency` (ISO code, `EUR` in v1).
- Namespaces: `App\Actions\{Clients,Services,Inventory,Purchases,Appointments,Payments,Expenses}`, `App\Queries\{Calendar,Dashboard,Reports}`.
- Repeated submissions must be safe: write Actions that create payments, purchases or stock consumption accept a `request_key` (unique) so double-clicks/retries cannot duplicate them.

## 4. Localisation, currency, time

- Languages: English `en`, Georgian `ka`. Every user-facing string is translatable; no hardcoded UI text. The operator switches language; persist it (`users.locale`).
- Currency: EUR only in v1; schema and a Money abstraction must allow more currencies later without redesign. No conversion, no mixed-currency reports.
- Store timestamps in UTC; interpret/display appointment times in one explicit configured timezone (default `Asia/Tbilisi`, in `settings`). Use localised date/number formatting.

## 5. Domain definitions (use these exact terms in code and UI)

- **Final charge** — appointment-level amount the operator charges. Defaults to the sum of the services' price snapshots; the operator may reduce it. Payments are managed at appointment level, never per service line.
- **Payment** — cash received from a client. When recorded it is split (allocated) into: appointment charge, tip, and/or client credit.
- **Client credit** — money held for a client for future use. Not revenue when received. Balance = sum of `client_credit_movements`.
- **Tip** — separate voluntary amount, recorded at appointment level. It never reduces debt and never becomes credit. Excess cash is credit only if the operator chooses so; never assume it is a tip.
- **Client debt** (per appointment) = final charge − settled amount, where settled = charge allocations − refunds of those allocations + credit applied. Always derived from history, never an editable balance. Client debt = sum over appointments.
- **Refund** — a separate record linked to the original payment allocation (or a credit decrease). Never mutates or deletes the original. Cumulative refunds ≤ refundable amount.
- **Supplier payable** — purchase total − supplier payments. A supplier payment never adds stock.
- **Stock** — quantity per product = sum of `stock_movements.quantity` (derived, not editable).
- **Revenue** is service charges, not cash received. Deposits, credit, tips, refunds, purchases, supplier payments and expenses are all kept separate. Never count one amount twice (e.g. a supplier payment is not a second expense).

## 6. Integrity rules

- Financial rows and stock movements are append-only. Correct with compensating rows (`reverses_id`, adjustments), never edits or deletes.
- Original payments survive refunds. Historical purchase costs used for service cost never change.
- Appointment and service data is snapshotted when added; later catalogue edits never rewrite history.
- Catalogue entities with history use soft delete or `is_active`, never hard delete. Ledger rows are never cascade-deleted.
- Use foreign keys, indexes, decimal precision, unique keys and transactions to prevent partial writes.

## 7. Security and privacy

Authentication required; no public registration; keep authorisation simple (no roles). Client photos are stored on a private disk and served only through an authenticated route, with upload type/size validation. Use Laravel session/CSRF protections, keep secrets out of source control, and never log client notes or photo contents.

## 8. UX rules

Fast data entry; responsive (calendar and entry workflows usable on mobile). Provide empty, loading, validation and destructive-action states. Use consistent terms: appointment charge, amount paid, client debt, client credit, tip, purchase, supplier debt, stock movement. Make cancel vs delete obvious. Warn (never block) on negative/low stock and overdue supplier payments. Skip confirmation dialogs for routine non-destructive actions.

## 9. Schema (proposed — confirm per step, create only when a step needs it)

Conventions: `id`, `created_at`, `updated_at` on all; `SD` = soft deletes; money `decimal(12,2)` + `currency char(3) default 'EUR'`; quantities `decimal(12,3)`; unit cost `decimal(14,6)`; times in UTC. Derived values are queries, not columns.

**Core**

- `users` — standard + `locale`. `settings` — `key` unique, `value` json (timezone, defaults).

**Clients**

- `clients` — name\*, phone, email, birth_date, notes. SD.
- `client_photos` — client_id, path (private disk), original_name, mime, size, label (before/after/other), taken_on, appointment_id null.

**Products & stock**

- `product_categories` — name.
- `products` — product_category_id null, name*, description, unit* (pcs/ml/g/U/box/vial/custom), min_stock, is_active, notes. SD.
- `stock_movements` (append-only) — product_id, quantity (signed), unit, type (purchase | service_consumption | manual_increase | manual_decrease | correction), occurred_at, purchase_item_id null, reason, note. Index (product_id, occurred_at).
- `stock_cost_layers` (FIFO) — product_id, stock_movement_id unique (incoming movement with known cost), received_quantity, unit_cost, received_at. Remaining = received − allocations.
- `stock_cost_allocations` — service_consumption_id, stock_cost_layer_id, quantity, unit_cost.

**Suppliers & purchasing**

- `suppliers` — name\*, contact_person, phone, email, address, notes, is_active. SD.
- `purchases` — supplier_id, purchased_on, invoice_ref, due_on null, total_cost, notes, request_key unique.
- `purchase_items` — purchase_id, product_id, quantity, unit, line_cost.
- `supplier_payments` (append-only) — supplier_id, purchase_id, amount, paid_on, note, reverses_id null, request_key unique. Initial "paid now" is a normal payment row.

**Services**

- `service_categories` — name, position, is_active.
- `services` — service_category_id, name\*, description, default_price, default_duration_min, is_active, internal_notes. SD.
- `service_materials` — service_id, product_id, default_quantity. Unique (service_id, product_id). Unit comes from the product.

**Appointments**

- `appointments` — client_id (restrict), starts_at, ends_at, status (scheduled | completed | cancelled | no_show), final_charge, notes, cancelled_at, cancellation_reason. SD. Index (starts_at, status).
- `appointment_services` — appointment_id, service_id, name_snapshot, list_price_snapshot, agreed_price null, duration_min_snapshot, position, completed_at null, completion_note.
- `appointment_service_materials` — appointment_service_id, product_id, planned_quantity, unit_snapshot.
- `service_consumptions` — appointment_service_id, product_id, quantity (actual), unit, stock_movement_id, cost_total null, cost_incomplete bool.

**Client finance**

- `client_payments` (append-only) — client_id, amount, received_at, note, reverses_id null, request_key unique.
- `client_payment_allocations` — client_payment_id, appointment_id, kind (charge | tip), amount. Allocations + deposit portion = payment amount (enforced in the Action).
- `client_credit_movements` (append-only) — client_id, type (deposit | applied | refund | correction), amount (signed), appointment_id null, client_payment_id null, refund_id null, occurred_at, note.
- `refunds` — client_id, source (payment | credit), client_payment_allocation_id null, amount, reason\*, refunded_at.

**Expenses**

- `expense_categories` — name, is_active. `expenses` — expense_category_id, description, amount, incurred_on, payee, supplier_id null, note, attachment_path null. Product purchases are never entered here.

## 10. Open decisions (ask the operator when the owning step is reached)

- **D1** Money kept on a cancelled or no-show appointment: stay as history only, or be converted to client credit by an explicit action? (Step 5.5 / 6.x)
- **D2** Which date puts a charge into a report period: appointment date (proposed default) or service completion date? (Step 7.3)
- **D3** Is a phone number required on a client? (Step 2.2)
