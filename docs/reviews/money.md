# Money review

## Findings

### High — A payment can allocate money to another client’s appointment

- **File and line:** `app/Actions/Payments/RecordClientPayment.php:31-35`, `63-69`
- **Reproduce:** Create clients A and B, create an appointment for B, then call `RecordClientPayment` with `client_id` A and an allocation for B’s appointment. The action accepts it and records the payment under A while reducing B’s appointment debt.
- **Convention:** Every allocation must belong to the client whose payment is being recorded; Actions own this business rule.
- **Smallest fix:** Before writing, require every allocated appointment’s `client_id` to equal the validated payment `client_id`.

### High — Payment and refund actions accept unsupported currencies

- **File and line:** `app/Actions/Payments/RecordClientPayment.php:26`; `app/Actions/Payments/RecordClientDeposit.php:23`; `app/Actions/Payments/RefundClient.php:28`; `app/Actions/Expenses/RecordExpense.php:24`; `app/Actions/Appointments/CreateAppointment.php:22`; `app/Actions/Appointments/UpdateAppointment.php:18`; `app/Queries/Reports/ReportsQuery.php:251-275`
- **Reproduce:** Call `RecordClientPayment` with `currency` set to `USD` and a valid allocation, then load the revenue report. The action accepts the payment and the report adds its amount to EUR amounts without currency grouping or conversion. The deposit action accepts a currency but does not persist it.
- **Convention:** v1 is EUR-only; mixed-currency totals are out of scope.
- **Smallest fix:** Validate `currency` as `EUR` on every write action and reject allocations whose appointment currency differs.
- **Phase 2:** Fixed by restricting all six variable-currency write validators to EUR; regression coverage added for payments, deposits, refunds, expenses, and appointment create/update.

### High — A payment refund can be recorded against a different client

- **File and line:** `app/Actions/Payments/RefundClient.php:23-33`, `37-43`
- **Reproduce:** Create an allocation for client A, then call `RefundClient` with that allocation ID and client B’s ID. The refund is accepted with B as its owner while the referenced allocation belongs to A.
- **Convention:** A refund is linked to and belongs to the client whose original allocation is being refunded.
- **Smallest fix:** Require an allocation ID for `source=payment`, load its appointment/payment client, and reject a mismatch with `client_id`.

### Medium — SQLite money aggregates leave decimal-safe arithmetic

- **File and line:** `app/Actions/Payments/RefundClient.php:106-110`, `app/Actions/Payments/ApplyClientCredit.php:38-41`, `69-73`, `app/Queries/Reports/ReportsQuery.php:269-274`
- **Reproduce:** Record multiple fractional-cent-scale ledger values through database fixtures or direct rows and call the balance/refundable/report methods. These call SQL `SUM`; Laravel 13’s installed query builder returns non-integer numeric aggregates as floats, which are then string-cast for BCMath.
- **Convention:** With the configured SQLite database, money arithmetic must use decimal-safe strings and must not pass through floats.
- **Docs reference:** Laravel Boost search, Laravel 13 `Queries → Aggregates`; installed framework `Illuminate\Database\Query\Builder::numericAggregate()` casts decimal aggregate results to `float`.
- **Smallest fix:** Fetch the decimal strings and sum them with BCMath (or use an integer-minor-unit representation consistently).
- **Phase 2:** Replaced decimal amount columns with integer minor units in a new migration. SQL `SUM` remains and now aggregates integer cents; payment, credit, debt, payable, expense, dashboard, and report calculations use integer-backed `Money` values. Six-decimal FIFO unit rates are stored as scaled integer micros to retain sub-cent precision. Legacy decimal amounts convert without changing their value; the final service cost rounds half-up to cents.

### Medium — Allocation and client-credit ledger rows do not store currency

- **File and line:** `database/migrations/2026_12_24_192602_create_client_payment_allocations_table.php:11-17`; `database/migrations/2026_12_24_192603_create_client_credit_movements_table.php:11-22`; `app/Actions/Payments/RecordClientDeposit.php:20-42`
- **Reproduce:** Record a client deposit with a currency other than EUR; the validator accepts it, but the created credit movement has no currency column. Payment allocations likewise keep an amount without a currency snapshot.
- **Convention:** Money columns carry an ISO currency so future currencies do not require a schema redesign.
- **Smallest fix:** For the current EUR-only release, reject non-EUR input. To meet the schema convention for future currencies, add currency to both tables and snapshot it when writing; this requires a new migration.
- **Withdrawn after operator decision:** v1 remains EUR-only and does not add currency columns. The future office-owned currency model is context only and is not implemented here.

### Medium — Refund, credit-application, and supplier-payment limits are checked before their write transactions

- **File and line:** `app/Actions/Payments/RefundClient.php:37-55`; `app/Actions/Payments/ApplyClientCredit.php:38-50`; `app/Actions/Purchases/RecordSupplierPayment.php:32-48`
- **Reproduce:** Submit two requests with distinct request keys against the same refundable allocation, client-credit balance, or purchase payable at the same time. Both can read the same available balance before either transaction appends its ledger row.
- **Convention:** Ledger limits must remain valid across the full transaction, including concurrent submissions.
- **Smallest fix:** Move the availability check into the write transaction and serialize on the owning allocation, client, or purchase before calculating and appending.

## Withdrawn after operator clarification

### Charge allocations may exceed the current appointment charge

The operator confirmed service prices are flexible and the final amount charged may exceed the appointment’s current/default charge. The excess can remain a charge and must not be silently classified as a tip. The reported behavior is accepted; no cap or payment calculation change will be made.

