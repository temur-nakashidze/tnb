# Stages — index, protocol, status

Read order each session: `AGENTS.md` → this file → the ONE stage file marked current. Nothing else.

## Protocol (one step at a time)

1. Find **Current step** below. Open only its stage file.
2. **Plan** (max ~10 lines): tables/files touched, assumptions, questions. If a question blocks data integrity or workflow, ask and wait.
3. **Build** only that step. "Build" means "make sure this exists and works": reuse existing UI and wire it up, add only what is missing, and do not recreate or restyle. "Done when" criteria still apply to existing UI. Create only the migrations/tables the step needs.
4. **Verify**: run the step's tests (and the full suite if shared code changed). Report failures honestly.
5. **Report** using the template, set the step to `awaiting approval`, and **stop**.
6. Continue only after the operator writes `approved` (or `approved 3.2`). Then mark the step `[x]`, advance **Current step**, and repeat.
7. Rework requests keep the step open; fix, re-verify, re-report.

Stage order is a dependency order: Stage 3 (inventory) comes before Services and Appointments because recipes and completion need products and the stock ledger.

## Step report template

```
Step X.Y — <name>   Status: awaiting approval
Changed: <files/tables, one line each>
Tests: <ran / passed / failed>
Assumptions (also in docs/DECISIONS.md): <list or none>
Questions: <list or none>
```

## Token rules

- In step 0.1, list the existing screens and reusable components with their paths in `docs/UI.md`. In later steps, check that file before searching the repo, and update it when UI is added.
- Do not reread the whole spec, other stages, or unrelated code. Use search on the repo, not full scans.
- Reports stay under ~15 lines. No restating requirements.
- Record decisions in `docs/DECISIONS.md` (one line each: date, step, decision) so they are not re-asked.

## Status board

**Current step: 1.3** (update after each approval)

Legend: `[ ]` todo · `[~]` awaiting approval · `[x]` approved

### 00 — Inspection (`00-inspection.md`)

- [x] 0.1 Inspect repo and report
- [x] 0.2 Confirm plan and schema adjustments

### 01 — Foundation (`01-foundation.md`)

- [x] 1.1 Single-operator authentication
- [x] 1.2 Localisation en/ka
- [~] 1.3 Money, currency and timezone
- [ ] 1.4 App shell and shared UI states
- [ ] 1.5 Settings page

### 02 — Clients (`02-clients.md`)

- [ ] 2.1 Client model and migration
- [ ] 2.2 Client list and form
- [ ] 2.3 Client profile shell
- [ ] 2.4 Private photos

### 03 — Inventory and purchasing (`03-inventory-purchasing.md`)

- [ ] 3.1 Products and categories
- [ ] 3.2 Stock movement ledger and adjustments
- [ ] 3.3 Suppliers
- [ ] 3.4 Record a purchase
- [ ] 3.5 Supplier payments and payables
- [ ] 3.6 FIFO cost layers and consumption
- [ ] 3.7 Inventory, purchase and supplier pages

### 04 — Services (`04-services.md`)

- [ ] 4.1 Categories and services
- [ ] 4.2 Default materials
- [ ] 4.3 Service pages

### 05 — Appointments and calendar (`05-appointments.md`)

- [ ] 5.1 Appointment creation with snapshots
- [ ] 5.2 Calendar views
- [ ] 5.3 Appointment details and editing
- [ ] 5.4 Complete one service
- [ ] 5.5 Cancel, delete, no-show, cancelled history

### 06 — Client finance (`06-client-finance.md`)

- [ ] 6.1 Final charge and payments
- [ ] 6.2 Client credit
- [ ] 6.3 Tips
- [ ] 6.4 Refunds
- [ ] 6.5 Debt queries and "who owes me" page
- [ ] 6.6 Client financial history

### 07 — Dashboard, finance, reports (`07-dashboard-reports.md`)

- [ ] 7.1 Expenses
- [ ] 7.2 Finance transaction list
- [ ] 7.3 Dashboard
- [ ] 7.4 Reports: revenue and clients
- [ ] 7.5 Reports: purchasing, inventory, margins, expenses

### 08 — Hardening (`08-hardening.md`)

- [ ] 8.1 Security and private-file review
- [ ] 8.2 Backups and restore
- [ ] 8.3 Test gap audit
- [ ] 8.4 UX, responsive and accessibility pass
- [ ] 8.5 Translation completeness
