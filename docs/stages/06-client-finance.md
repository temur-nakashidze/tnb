# Stage 6 — Client finance

Rules (all payments are cash in v1)
- Payments belong to a client and are allocated to an appointment charge, a tip, and/or client credit. Support full, partial and multiple payments per appointment, advance deposits (no appointment needed), applying credit, and refunds.
- **Debt** = final charge − (charge allocations − refunds of them + credit applied). Always derived, never a stored editable balance. Example: charge €180, paid €100 → debt €80.
- **Credit**: money received but not applied. Example: charge €200, client gives €250 → apply €200, record €50 credit. Applying credit later creates an auditable `applied` movement. Credit is not revenue when received.
- **Tip**: appointment-level, separate from charge and credit. Example: charge €150, tip €10, client gives €160 → charge settled €150, tip €10, credit €0. Never treat a tip as part of the balance. Tips can be corrected only with auditable (compensating) rows.
- If cash exceeds the charge and the operator keeps the excess, it becomes credit, not a tip, and only by the operator's choice.
- **Refund**: separate record linked to the original payment allocation (or a credit-decrease movement). Never edits or deletes the original. Validate cumulative refunds ≤ refundable. Credit refunds are credit movements, not appointment-payment refunds.
- All writes are append-only with `request_key` where noted in AGENTS.md.

## 6.1 Final charge and payments
Build: edit `final_charge` (shows the reduction from the list total); `client_payments`, `client_payment_allocations`, `RecordClientPayment` Action; payment dialog with remaining debt and an excess choice (credit or separate tip); payment history on the appointment.
Done when: tests cover partial and multiple payments, reduced charge, debt calculation, double submit.

## 6.2 Client credit
Build: `client_credit_movements`; advance deposit without an appointment (workflow D); apply some or all credit to an appointment; credit balance query.
Done when: tests cover partial credit application, the €250/€200 example, and applying more than available being rejected.

## 6.3 Tips
Build: record tip (allocation kind `tip`) with history; shown separately everywhere.
Done when: tests prove a tip never changes debt or credit.

## 6.4 Refunds
Build: `refunds`, `RefundClient` Action (payment refund and credit refund), refundable-amount validation, reason required, refund history.
Done when: tests cover full and partial refunds, cumulative limit, original payment untouched, credit refund as a credit movement.

## 6.5 Debt queries and "who owes me" page
Build: `App\Queries` for per-appointment and per-client debt; receivables page: per client, one row per appointment with charge, paid, owed, age (flag > 14 days); credit shown beside debt but never netted; shortcuts to record payment and apply credit.
Done when: the page matches the derived formulas and tests cover mixed debt/credit clients.

## 6.6 Client financial history
Build: the client profile Financial history tab (ledger of charges, payments, credit movements, tips, refunds) and the profile summary cards fed by real data.
Done when: totals match the receivables page.
