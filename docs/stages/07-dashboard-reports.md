# Stage 7 — Dashboard, finance and reports

Rules
- Label each metric and document how it is calculated. Distinguish revenue (service charges) from cash receipts, and profit estimates from cash flow. EUR only.
- Keep separate: service charges, client cash receipts, credit received, credit applied, tips, refunds, product purchases, supplier payments, other expenses, client receivables, supplier payables.
- Do not label all cash as revenue; do not count deposits as revenue; do not count a supplier payment as a second expense.
- Period-dependent: revenue, tips, appointment counts, trend. Always "right now": client debt, client credit, supplier debt, upcoming appointments, low stock, upcoming supplier payments, recent transactions. Ask **D2** at 7.3.

## 7.1 Expenses
Build: `expense_categories`, `expenses` (category, description, amount, date, payee/supplier, note, optional attachment), CRUD. Product purchases are never entered here.
Done when: tests prove purchases are not double-counted.

## 7.2 Finance transaction list
Build: one chronological list built by a Query (no giant polymorphic table) across payments, credit movements, tips, refunds, supplier payments, purchases and expenses; filters (dates, type); each row keeps its own type label.
Done when: refunds appear as separate rows next to the original payment.

## 7.3 Dashboard
Build: period selector (Today / This week Mon–Sun / This month / Custom, in the app timezone); cards: service charges (tips shown separately), client debt (links to the receivables page), supplier debt, appointment count; upcoming appointments, low-stock, upcoming supplier payments, recent transactions; quick actions; states for empty account, overdue supplier payment, negative/low stock.
Done when: changing the period updates only period-dependent cards; "For this period" and "Right now" labels exist.

## 7.4 Reports: revenue and clients
Build date-range reports: revenue by period, by service/category, completed services, appointment counts and statuses, client debts, credit balances, tips, refunds.
Done when: each report states its definition on the page.

## 7.5 Reports: purchasing, inventory, margins, expenses
Build: product purchase costs, supplier balances and due dates, inventory quantities and movements, material cost per completed service, estimated service margin (marked "estimate"; incomplete cost flagged), other expenses.
Done when: margins use actual consumption and flag incomplete costs.
