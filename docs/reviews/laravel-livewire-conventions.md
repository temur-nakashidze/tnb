# Laravel and Livewire conventions review

Earlier conventions reports were not used as evidence. Findings below were checked against current code and Laravel Boost documentation for Laravel 13 and Livewire 4.

## Real convention violations

### Medium — Components perform read queries and stock calculation directly

- **Files and lines:** `resources/views/pages/expenses/⚡index.blade.php:35-38,96`; `resources/views/pages/appointments/cancelled-history.blade.php:29-37`; `resources/views/pages/inventory/⚡show.blade.php:31-36`; `resources/views/pages/services/⚡show.blade.php:37-45`.
- **Convention:** Project architecture puts read logic in `app/Queries` and keeps Livewire components thin. The service detail component also calculates stock by loading and reducing every movement itself.
- **Docs reference:** [Livewire 4 Form Objects](https://livewire.laravel.com/docs/4.x/forms#extracting-a-form-object) documents extracting component concerns; the local `AGENTS.md` architecture rule assigns reads to `app/Queries`. Laravel Boost confirmed installed Livewire 4 and Laravel 13 docs.
- **Reproduce:** Open/reload these screens and inspect the component methods; the listed query builder calls execute in the component rather than a Query class.
- **Smallest fix:** Move each read and the stock balance calculation into a focused Query class, then have the component pass its filters and display the returned data.
- **Phase 2:** Moved expense category/supplier and list reads, appointment history reads, inventory purchase-item reads, and service material stock quantities behind Query classes. Focused feature coverage and the full suite pass.

## Consistency issues

### Low — Larger forms mix Form objects and component-owned arrays

- **Files and lines:** `resources/views/pages/inventory/⚡index.blade.php:27-56`; `resources/views/pages/services/⚡index.blade.php:24-37`; `resources/views/pages/expenses/⚡index.blade.php:13-31`. Larger forms already use dedicated objects in `app/Livewire/Forms/PurchaseEntryForm.php` and `AppointmentEditForm.php`.
- **Convention:** Keep larger Livewire forms in Form objects for consistent ownership of form state and validation rules.
- **Docs reference:** [Livewire 4 Form Objects](https://livewire.laravel.com/docs/4.x/forms#extracting-a-form-object) says Form Objects help keep larger components cleaner by grouping form properties and validation logic. This is a consistency recommendation, not a correctness requirement.
- **Reproduce:** Compare these form state/rule definitions with the purchase and appointment components.
- **Smallest fix:** Extract one form object per larger form when that form is next touched; avoid changing form behavior.
- **Phase 2:** Added `ProductEntryForm`, `ServiceEntryForm`, and `ExpenseEntryForm`. Each component now delegates state and validation rules to its form object; service materials are included in the service form. Existing save and validation behavior remains covered.

## Verified checks

- Livewire 4 documentation says public model IDs can be changed by clients unless locked, while Eloquent model properties are protected by Livewire. The inspected stored IDs in inventory, client list, and client profile components use `#[Locked]`; the client profile stores its `Client` as a model property.
- All `@foreach` blocks found under `resources/views/pages` have a `wire:key` on their rendered loop element.
- Public write methods checked in the inspected components validate submitted form data and delegate persistence to Actions. No authorization gap was established in this area beyond issues documented separately in the security report.
