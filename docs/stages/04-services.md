# Stage 4 — Services

Rules
- Services belong to editable categories (never hardcode categories or services). Example categories are only examples.
- Service fields: name, category, description, default price (EUR), default duration (min), active/inactive, internal notes, default materials (product + quantity; unit comes from the product).
- A service can use several products; a product can be used by many services with different quantities.
- Deactivate/reactivate instead of deleting; never hard-delete a service with usage.
- Catalogue edits must never change past appointments (snapshots happen in Stage 5).

## 4.1 Categories and services
Build: `service_categories`, `services` (soft delete), CRUD, deactivate/reactivate.
Done when: tests cover CRUD and deactivation.

## 4.2 Default materials
Build: `service_materials` editor inside the service form; estimated material cost from known purchase cost (show "cost unknown" when none).
Done when: tests cover multiple materials per service and the same product in several services.

## 4.3 Service pages
Build: service list (filters, status), service details (default materials, estimated cost, completed count placeholder).
Done when: pages render with zero history.
