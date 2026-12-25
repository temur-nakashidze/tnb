# Stage 5 — Appointments and calendar

Rules
- One appointment: one client, many services. Statuses only: `scheduled`, `completed`, `cancelled`, `no_show`.
- Scheduling reserves no stock and deducts nothing. Start/end times are editable; default end = start + sum of service durations.
- On adding a service, snapshot: name, list price, agreed price (if set), duration, planned materials. Later catalogue edits never rewrite them.
- Each service is completed individually. Appointment becomes `completed` only when all its services are completed; partial progress is shown per service.
- Completion: show planned materials → edit actual quantities (more, less, zero) → add extra products → show estimated material cost and stock warnings → confirm → ONE transaction creates the completion, consumption rows and stock movements (`ConsumeStock`). Never block on negative stock.
- Cancel ≠ delete. Cancel keeps the appointment and all history, sets `cancelled`, hides it from the normal calendar, keeps payments and credit, does not refund, does not touch stock, takes an optional reason, and needs explicit confirmation if services were already completed. Delete is separate, explicit, confirmed, and unavailable when financial or completed-service history exists.
- Cancelled appointments live in a separate cancelled-history list. Ask **D1** at 5.5.

## 5.1 Appointment creation with snapshots
Build: `appointments`, `appointment_services`, `appointment_service_materials`; `CreateAppointment` Action (workflow: pick or quick-add client → pick active services → snapshots → date/start/end → save as scheduled); `final_charge` defaults to the sum of price snapshots.
Done when: tests cover multiple services, snapshots surviving catalogue edits, no stock change.

## 5.2 Calendar views
Build: `App\Queries\Calendar` queries; Day, Week, Month views; status filter; click an empty slot to quick-create; click an event to open details; hide cancelled by default.
Done when: views render events correctly, including adjacent and overlapping appointments.

## 5.3 Appointment details and editing
Build: details page (services with per-service state, notes), edit date/time and services. A completed service is locked with a warning, never silently replaced.
Done when: tests cover editing times and adding/removing unfinished services.

## 5.4 Complete one service
Build: `CompleteService` Action + modal (workflow B), `service_consumptions`, appointment status recalculation.
Done when: tests prove actual quantity overrides the default recipe, extra products work, stock is deducted only at completion, negative stock is allowed with a warning, status recalculates, double submit is safe.

## 5.5 Cancel, delete, no-show, cancelled history
Build: Cancel and Delete actions with distinct dialogs, no-show status, cancelled-history page. Ask **D1** before building.
Done when: tests prove cancel/no-show never change stock, payments and credit are preserved, delete is refused when history exists.

## 5.6 Replace event-calendar with a Zap-backed calendar UI
Build: remove `@event-calendar/core`; replace the browser calendar with a responsive Livewire calendar using Flux controls and Alpine only for client-side interaction that benefits from it. Support month, week and day views, status filtering, navigation, appointment links and quick creation from a selected date/time. Keep `appointments` as the domain source of truth and mirror scheduled appointments into Zap schedules; preserve existing overlapping appointments. Convert legacy local timestamps to UTC and backfill existing scheduled appointments.
Done when: calendar screens and quick-create work without `event-calendar`, appointment schedule mirrors stay in sync on create/edit/complete/cancel/delete, and en/ka strings exist.
