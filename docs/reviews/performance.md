# Performance review

## Findings

### Medium — Purchasing report loads stock movements once per product

- **File and lines:** `app/Queries/Reports/PurchasingReportQuery.php:140-147`.
- **Convention:** Avoid N+1 queries; aggregate or batch-load the data needed for all products.
- **Docs reference:** [Laravel 13 Eloquent eager loading](https://laravel.com/docs/13.x/eloquent-relationships#eager-loading) explains that per-record queries create the N+1 problem and recommends eager/batched retrieval. Laravel Boost confirmed the Laravel 13 documentation.
- **Reproduce:** Open the purchasing report with multiple active products and inspect database queries: the `inventory()` method runs one `stock_movements` query for each product, in addition to loading products.
- **Smallest fix:** Fetch the required stock movement rows for all active product IDs in one query and group/sum them in the Query class, or use one grouped quantity query that preserves the project’s decimal-safe calculation rules.
- **Phase 2:** Batch-loaded movements for active products and kept quantity accumulation in BCMath. A query-count regression test confirms one stock-movement query with three products.

### Medium — Expense screen loads the complete expense history into component state

- **File and lines:** `resources/views/pages/expenses/⚡index.blade.php:33-38,95-97`.
- **Convention:** Bound list views and Livewire state to a page or filter window as records grow.
- **Docs reference:** [Laravel 13 pagination](https://laravel.com/docs/13.x/pagination) documents paginating query results and rendering page links; Laravel Boost confirmed Laravel 13 pagination support.
- **Reproduce:** Add a large expense history and open or record an expense; each mount and successful write fetches every expense and retains the entire collection in public Livewire state.
- **Smallest fix:** Return a paginator from an expense Query and keep only the current page in component state; compute any total separately without loading all rows.
- **Phase 2:** Added a paginated Expense Query, retained an all-record count and streamed decimal-safe total, and kept the existing expense list/card UI. Regression coverage verifies pagination and full-history totals.

No application code was changed during this review.
