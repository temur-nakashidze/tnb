# Stage 3 — Inventory and purchasing

Rules
- Units: pcs, ml, g, U, box, vial, custom. Never convert between units unless an explicit conversion rule exists; a box is not N pieces unless defined.
- Stock is a ledger. Never overwrite quantity; corrections are new movements. Negative stock is allowed and traceable; warn on negative or below minimum, never block.
- Keep purchase, stock receipt, payable and cash payment distinct. Stock is added when the purchase is recorded, never when it is paid. A later supplier payment is not a second expense.
- Valuation: FIFO cost layers linked to incoming stock. No batch or expiry tracking. If stock is negative or cost is unknown, mark cost incomplete; never invent a cost.

## 3.1 Products and categories
Build: `product_categories`, `products` (soft delete, `is_active`), CRUD, unit picker incl. custom, minimum stock.
Done when: CRUD works; products with history cannot be hard-deleted.

## 3.2 Stock movement ledger and adjustments
Build: `stock_movements` (append-only), `RecordStockMovement` Action, query for current quantity and low/negative flags, manual increase/decrease/correction UI with reason and a projected-quantity preview.
Done when: tests prove an adjustment creates a movement, quantity is the sum of movements, and negative stock is allowed with a warning state.

## 3.3 Suppliers
Build: `suppliers` (soft delete, `is_active`) CRUD with notes.
Done when: CRUD works and tests pass.

## 3.4 Record a purchase
Build: `purchases`, `purchase_items`, `RecordPurchase` Action in one transaction: purchase + items + incoming stock movements + FIFO cost layers + initial "paid now" supplier payment row (if any). Fields: supplier, date, lines (product, quantity, unit, line cost), total, paid now, optional due date, invoice ref. `request_key` makes retries safe.
Done when: tests prove stock increases exactly once, costs are retained, a double submit creates one purchase.

## 3.5 Supplier payments and payables
Build: `supplier_payments` (append-only), `RecordSupplierPayment` Action, derived owed per purchase and per supplier, due and overdue queries.
Done when: tests prove a later payment reduces the payable and adds no stock, partial/unpaid/fully paid states are right, overpaying is rejected.

## 3.6 FIFO cost layers and consumption
Build: `stock_cost_allocations`, `ConsumeStock` Action (negative movement + FIFO allocation to oldest layers; if layers run out, allocate what exists and mark cost incomplete). Used later by service completion.
Done when: tests prove stable historical cost after later price changes, partial allocation sets incomplete, negative stock is allowed.

## 3.7 Inventory, purchase and supplier pages
Build: inventory overview (active, low, negative, estimated stock value), product details with movements, movement history page with filters; purchases list, purchase details with payment history and "record supplier payment"; supplier list and profile (totals, paid, outstanding, overdue).
Done when: pages render empty and populated, warnings are visible, en/ka present.
