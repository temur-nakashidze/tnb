# Stock review

## Findings

### High — Concurrent service completions can allocate the same FIFO stock twice

- **File and line:** `app/Actions/Inventory/ConsumeStock.php:72-77`, `84-105`
- **Reproduce:** With one FIFO layer of 1 unit and no allocations, submit two different consumption requests for 1 unit concurrently. Both transactions can read the empty allocation set and write a 1-unit cost allocation. The stock ledger correctly becomes negative, but known-cost allocations exceed the received layer and both services receive a cost.
- **Convention:** FIFO layers must not be allocated beyond received quantity; multi-row stock writes are transactional.
- **Docs reference:** Laravel Boost search, Laravel 13 `Queries → Pessimistic Locking` recommends `lockForUpdate()` within the transaction for rows participating in a balance check.
- **Smallest fix:** Lock the relevant product/layer rows inside the transaction before calculating remaining layer quantities and writing allocations.

### High — Service material cost can be truncated by one cent in the SQLite database

- **File and line:** `app/Actions/Inventory/ConsumeStock.php:122-133`; `app/Actions/Appointments/CompleteService.php:68-72`; `app/Queries/Reports/PurchasingReportQuery.php:204-218`; `database/migrations/2026_12_24_175643_create_service_consumptions_table.php:18`
- **Reproduce:** Record a purchase of 3 units for €10.00. FIFO unit cost is `3.333333`; consuming all 3 produces `9.999999`. SQLite keeps this value in the `decimal(12,2)` column as a REAL (confirmed with a read-only query), and the report passes it to `bcadd(..., scale: 2)`, which yields `9.99` instead of €10.00.
- **Convention:** Persisted money and reported material cost use two decimal places with explicit decimal-safe rounding.
- **Smallest fix:** Apply an explicit, agreed two-decimal rounding rule to the FIFO allocation total before storing `service_consumptions.cost_total`.
- **Phase 2:** The integer minor-unit money conversion stores the final service material cost after half-up cent rounding. A regression test covers consuming 3 units purchased for €10.00.

### Medium — Manual stock decreases do not reduce FIFO layer value

- **File and line:** `app/Actions/Inventory/RecordStockMovement.php:61-81`; `app/Queries/Inventory/InventoryQuery.php:33-46`, `138-164`
- **Reproduce:** Purchase 10 units at €10 each, then record a manual decrease of 2. Current quantity becomes 8, but no cost allocation is recorded; overview stock value remains €100 instead of €80.
- **Convention:** Stock quantity and estimated value should reflect stock movements; cost layers represent the remaining known-cost stock.
- **Smallest fix:** Allocate manual decreases against FIFO layers in the same transaction, or define and store a compensating cost-layer adjustment.
- **Phase 2:** Added a nullable stock-movement link to cost allocations. Manual decreases now allocate write-offs oldest-first, or against an optional selected batch; excess quantity remains negative and uncosted. The allocations are excluded from service consumption records and reduce estimated inventory value.

### Medium — A stock movement can claim to reverse an unrelated movement

- **File and line:** `app/Actions/Inventory/RecordStockMovement.php:24-35`, `56-80`
- **Reproduce:** Create a +5 movement for product A, then submit a movement for product B with `reverses_id` set to product A’s movement. The action accepts the relationship and writes a reversal that cannot reverse the referenced product’s quantity.
- **Convention:** A compensating stock row must reference a movement for the same product and reverse its signed quantity; ledger history must stay meaningful.
- **Smallest fix:** When `reverses_id` is present, validate same product, opposite signed quantity, and that the original has not already been reversed.
- **Phase 2:** Fixed by validating product, signed quantity, and one-reversal-only inside the transaction while locking the original movement. Regression coverage passes for mismatched product, mismatched quantity, and duplicate reversal.

