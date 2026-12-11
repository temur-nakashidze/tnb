# Stage 8 — Hardening

## 8.1 Security and private-file review
Review auth, CSRF, session settings, secrets, logging of sensitive data, photo access, upload validation. Report findings; fix agreed items.
Done when: unauthenticated access to any data or photo is proven impossible by tests.

## 8.2 Backups and restore
Configure regular database backups and backups of private uploaded files. Document destination, retention and a tested restore procedure in `docs/BACKUPS.md`.
Done when: a restore was actually performed on a copy.

## 8.3 Test gap audit
Compare tests with this checklist and add what is missing: multi-service appointment; per-service completion and status recalculation; actual consumption overriding recipe; extra products; stock deducted only on completion; negative stock allowed; cancel/no-show leave stock unchanged; catalogue edits keep snapshots; reduced charge; partial and multiple payments; debt; advance credit and partial application; excess to credit; tips separate; full/partial refunds and the cumulative limit; purchase adds stock once; partial/unpaid purchases; later supplier payments add no stock; adjustments create movements; stable FIFO costs; purchases not double-counted as expenses; en/ka parity; private photo access.
Done when: every item has a test or a written reason.

## 8.4 UX, responsive and accessibility pass
Check empty/loading/validation/destructive states on every screen, mobile calendar and entry flows, keyboard use, labels and contrast, consistent terminology.
Done when: a short checklist report per area is approved.

## 8.5 Translation completeness
Verify every user-facing string exists in en and ka, including validation and enum labels; check Georgian text fits in tight layouts.
Done when: the parity test passes and layouts were spot-checked.
