# Decisions log

One line each: date · step · decision.

- 2026-12-22 · 0.2 · Approved schema adjustments: `request_key` + `reverses_id` on `stock_movements`; `request_key` on `refunds`, `client_credit_movements`, `expenses`; explicit `currency` on all money/cost tables; add `client_credit_movements.refund_id` FK in step 6.4; `restrictOnDelete()` on all ledger FKs; expense attachments on private `local` disk; SQLite decimal values handled via decimal-safe strings in PHP; `services.service_category_id` nullable.
- 2026-12-22 · 0.2 · Leave `AGENTS1.md` untouched and keep open decisions D1–D3 for their owning steps (2.2, 5.5/6.x, 7.3).
