# Stage 2 — Clients

Rules: operator enters clients manually. Required: full name. Optional: phone (see D3), email, birth date, notes, photos. No patient portal, marketing automation or clinical charting. Photos are private.

## 2.1 Client model and migration
Build: `clients` table (soft delete), model, factory, validation rules in a form/DTO.
Done when: factory works; tests cover create/update/soft delete.

## 2.2 Client list and form
Build: list with search (name/phone), add/edit client form (create also usable as quick-add from the appointment form later), delete as soft delete with confirmation.
Ask D3 (is phone required?).
Done when: CRUD works en/ka, thin Livewire components call Actions/Queries.

## 2.3 Client profile shell
Build: profile page with header, summary cards (debt, credit, appointment count, total charges) and tabs: Appointments, Photos, Financial history, Notes. Finance/appointment tabs show empty states until their stages exist.
Done when: profile renders with zero data without errors.

## 2.4 Private photos
Build: `client_photos`, upload (validate type and size), private disk, authenticated serving route, label (before/after/other), delete with confirmation.
Done when: tests prove unauthenticated users cannot fetch a photo and no public URL exists.
