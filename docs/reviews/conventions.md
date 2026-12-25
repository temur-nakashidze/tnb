# Laravel and Livewire conventions review

Versions checked: Laravel 13.45.0, Livewire 4.4.11. Review scope: application Actions, Queries, Models, routes, and first-party Livewire components/views. Laravel Boost documentation was searched for the installed versions before assessing framework patterns.

Follow-up: remediation for the findings below has been applied. Tests were not run.

## Real bugs

### Appointment credit applied is reported incorrectly

- **File / lines:** [resources/views/pages/appointments/⚡show.blade.php](/Users/farzad/Herd/tnb/resources/views/pages/appointments/⚡show.blade.php:327), lines 327 and 343–348.
- **Convention:** A derived financial amount must use the corresponding ledger history. Credit applications are recorded in `client_credit_movements`; payment allocations are separate. The current component copies charge allocations into `creditAppliedAmount`, and `debt()` always adds zero credit.
- **Docs reference:** [Livewire computed properties](https://livewire.laravel.com/docs/4.x/computed-properties) recommends deriving computed values from their source data; this is also inconsistent with the project’s defined debt formula.
- **Severity:** High — appointment detail can show an incorrect credit-applied amount and an overstated remaining debt after client credit is applied.
- **Smallest fix:** Sum the appointment’s `applied` credit movements (as a positive display amount) in `recomputeFinancials()` and subtract that amount when calculating debt, including in `debt()`.

## Consistency and maintainability issues

### N+1 query growth in dashboard debt and stock totals

- **File / lines:** [app/Queries/Reports/DashboardQuery.php](/Users/farzad/Herd/tnb/app/Queries/Reports/DashboardQuery.php:51), lines 51–52 and 137–139; [app/Queries/Reports/DebtsQuery.php](/Users/farzad/Herd/tnb/app/Queries/Reports/DebtsQuery.php:38), lines 38–42 and 11–21.
- **Convention:** Eager-load or aggregate related records instead of querying once per parent and again per child. Dashboard loops over every client, then every appointment, then charge allocations/refunds; low-stock calculation also loads stock movements once per product.
- **Docs reference:** [Eloquent relationships: eager loading](https://laravel.com/docs/13.x/eloquent-relationships#eager-loading).
- **Severity:** Medium — query count grows with client, appointment, and product history and can make dashboard loads slow.
- **Smallest fix:** Add bulk query methods in `DebtsQuery` and `StockQuery` that aggregate the required ledger totals for all displayed IDs; have the dashboard call each once.

### Livewire components own read queries and business calculations

- **File / lines:** [resources/views/pages/clients/⚡debts.blade.php](/Users/farzad/Herd/tnb/resources/views/pages/clients/⚡debts.blade.php:48), lines 48–64 and 83–99; [resources/views/pages/appointments/⚡show.blade.php](/Users/farzad/Herd/tnb/resources/views/pages/appointments/⚡show.blade.php:319), lines 319–348; [resources/views/pages/inventory/⚡index.blade.php](/Users/farzad/Herd/tnb/resources/views/pages/inventory/⚡index.blade.php:127), lines 127–143.
- **Convention:** Components should validate UI input and delegate reads to `app/Queries`; derived financial and stock values belong in Queries. These components query models directly and compute balances/totals themselves. Similar direct reads appear in the purchase and service screens.
- **Docs reference:** [Livewire actions and security](https://livewire.laravel.com/docs/4.x/security) treats component actions as request boundaries; [Laravel Eloquent](https://laravel.com/docs/13.x/eloquent) documents model queries and relationship loading. The Actions/Queries split is the project architecture convention.
- **Severity:** Low — consistency issue; logic is harder to reuse and can drift between screens.
- **Smallest fix:** Move each read/calculation into its existing domain Query and call that Query from the component.

### Large Eloquent collections are kept in public Livewire properties

- **File / lines:** [resources/views/pages/purchases/⚡index.blade.php](/Users/farzad/Herd/tnb/resources/views/pages/purchases/⚡index.blade.php:12), lines 12–14 and 36–40; [resources/views/pages/inventory/⚡index.blade.php](/Users/farzad/Herd/tnb/resources/views/pages/inventory/⚡index.blade.php:12), lines 12–13 and 127–143.
- **Convention:** Keep public Livewire state small; fetch display data as needed rather than storing unbounded Eloquent records across requests. The purchases property loads all purchases with nested items, products, supplier, and payments.
- **Docs reference:** [Livewire properties](https://livewire.laravel.com/docs/4.x/properties) warns that large Eloquent collections can cause performance issues because Livewire re-executes their query during hydration; [computed properties](https://livewire.laravel.com/docs/4.x/computed-properties) are the documented alternative for derived/read-only data.
- **Severity:** Medium — serialization and hydration cost increases with ledger history.
- **Smallest fix:** Move purchase listing to a paginated Query-backed/computed result and keep only form state and selected IDs public. Apply the same approach to inventory when its product list grows.

### Record-selection IDs are mutable public state

- **File / lines:** [resources/views/pages/purchases/⚡index.blade.php](/Users/farzad/Herd/tnb/resources/views/pages/purchases/⚡index.blade.php:19), lines 19–20 and 130–153; [resources/views/pages/services/⚡index.blade.php](/Users/farzad/Herd/tnb/resources/views/pages/services/⚡index.blade.php:20), lines 20–21 and 144–173; [resources/views/pages/inventory/⚡index.blade.php](/Users/farzad/Herd/tnb/resources/views/pages/inventory/⚡index.blade.php:23), lines 23–24 and 45.
- **Convention:** Lock server-selected record IDs with `#[Locked]`; validate and authorize browser-provided action parameters before persisting. These editing/payment/deletion IDs are public scalars and are later used to load records or write ledger entries. Form IDs that are intentionally user-selectable should remain validated form input.
- **Docs reference:** [Livewire property security](https://livewire.laravel.com/docs/4.x/properties#security-concerns) and [authorizing action parameters](https://livewire.laravel.com/docs/4.x/security#authorizing-action-parameters).
- **Severity:** Medium — tampering can redirect a submitted operation to another record. The current single-operator model reduces cross-user impact but does not make the state immutable.
- **Smallest fix:** Add `#[Locked]` to server-selected scalar IDs and load/authorize the target inside the write action. Validate editable IDs in the relevant Action as well as the component.

### Larger forms are represented as component arrays instead of Form objects

- **File / lines:** [resources/views/pages/appointments/⚡show.blade.php](/Users/farzad/Herd/tnb/resources/views/pages/appointments/⚡show.blade.php:20), lines 20, 26, and 34–41; [resources/views/pages/purchases/⚡index.blade.php](/Users/farzad/Herd/tnb/resources/views/pages/purchases/⚡index.blade.php:21), lines 21 and 26–34.
- **Convention:** Extract larger Livewire forms and their validation rules into `Livewire\Form` classes. These screens have nested multi-field payment, purchase, and service-edit forms with repeated inline validation.
- **Docs reference:** [Livewire validation: Form objects](https://livewire.laravel.com/docs/4.x/validation#form-objects).
- **Severity:** Low — consistency and maintainability issue; current validation is present and not itself an ad-hoc check.
- **Smallest fix:** Extract one Form object per cohesive form and move its properties/rules there, leaving save orchestration in the component.

### A few rendered loops do not provide stable keys

- **File / lines:** [resources/views/components/appointments/⚡create-appointment-modal.blade.php](/Users/farzad/Herd/tnb/resources/views/components/appointments/⚡create-appointment-modal.blade.php:199), lines 199–201 and 268–272; [resources/views/pages/purchases/⚡index.blade.php](/Users/farzad/Herd/tnb/resources/views/pages/purchases/⚡index.blade.php:409), lines 409–414.
- **Convention:** Give each repeated rendered item a stable unique `wire:key`. Other loops in these views already do this; the listed loops are inconsistent.
- **Docs reference:** [Livewire troubleshooting: component mismatches](https://livewire.laravel.com/docs/4.x/troubleshooting#component-mismatches).
- **Severity:** Low — DOM reconciliation can behave incorrectly when adjacent options/items change.
- **Smallest fix:** Add a unique key based on client/service ID to repeated option elements and purchase item ID to detail rows.

## Checked with no finding

- Validation is generally performed with Laravel or Livewire validation rules; write use cases are mostly in `app/Actions`, with multi-row writes wrapped in `DB::transaction()`.
- Model relationships and Laravel 13 `casts()` methods are present across the domain models. No `env()` calls were found in `app`, `routes`, or first-party views.
- Several frequently rendered list loops already have stable keys. The findings above are the exceptions found in the inspected screens.

## Follow-up changes

- Appointment detail now gets credit applied, refunds, and remaining debt from the shared debt query.
- Dashboard debt reuses its eager-loaded appointment set, and dashboard/inventory stock totals read movements in bulk.
- Purchase history is paginated and computed; inventory products are computed. Purchase and appointment forms use Livewire Form objects.
- Client, service, inventory, and purchase reads used by the reviewed screens now go through Queries. Server-selected record IDs are locked.
- All first-party `@foreach` and `@forelse` loops have a `wire:key` on their repeated item.
- New Query and Form classes passed Pint and `php -l`; tests were not run.
