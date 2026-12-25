# Project review status

Phase 1 was review-only. Earlier reports were rechecked against current code. Phase 2 is in progress on approved findings, one at a time.

## Baseline checks

- Initial full test suite: **failed** — 223 passed, 2 failed, 3 errors, 2 skipped.
  - `tests/Feature/AppointmentEditTest.php:34` — expected local `11:00`, received `07:00`.
  - `tests/Feature/Auth/EmailVerificationTest.php:26` — expected a redirect, received HTTP 200.
  - `tests/Feature/CalendarQueryTest.php:30,62,88` — `CalendarQuery::events()` no longer exists.
- Pint check: **passed**.

## Area progress

- [x] Money — [`money.md`](money.md): 4 high, 3 medium findings.
- [x] Stock — [`stock.md`](stock.md): 2 high, 2 medium findings.
- [x] Security — [`security.md`](security.md): no findings.
- [x] Missing tests — [`missing-tests.md`](missing-tests.md): 3 high, 1 medium finding.
- [x] Laravel and Livewire conventions — [`laravel-livewire-conventions.md`](laravel-livewire-conventions.md): 1 medium, 1 low finding.
- [x] Performance — [`performance.md`](performance.md): 2 medium findings.
- [x] UI and translations — [`ui-translations.md`](ui-translations.md): 1 high, 1 medium finding.

## Phase 1 complete

Phase 1 identified 10 high, 10 medium, and 1 low finding. One high finding about charge allocations above appointment charge was withdrawn after operator clarification and recorded in [`money.md`](money.md) and `docs/DECISIONS.md`.

## Phase 2 progress

- [x] Money: payment allocation cannot target another client’s appointment — added a regression test and client-scoped appointment existence validation. Focused test file passed (7 tests); Pint passed. Full suite: 224 passed, 2 failed, 3 errors, 2 skipped; remaining failures/errors match the initial baseline.
- [x] Money: payment refund cannot be attributed to another client — added a regression test and verified the refund allocation belongs to the submitted client. Focused test file passed (7 tests); Pint passed. Full suite: 225 passed, 2 failed, 3 errors, 2 skipped; remaining failures/errors match the initial baseline.
- [x] Money: unsupported currencies are rejected — added six tests for payment, deposit, refund, expense, appointment create, and appointment update. All six passed; Pint passed. Full suite: 227 passed, 5 failed, 4 errors, 2 skipped. The payment, timezone, and calendar failures persist; additional dashboard and Zap appointment test failures appeared in this run and need separate review.
- [x] Stock: reversals must refer to the same product and equal-and-opposite quantity, and each movement can be reversed once. Inventory product tests passed (11); Pint passed. Full suite at that point: 229 passed, 5 failed, 3 errors, 2 skipped.
- [x] Missing tests: calendar tests now target the current query contract. All three calendar tests passed; Pint passed. Full suite at that point: 232 passed, 5 failed, 0 errors, 2 skipped.
- [x] Missing tests: appointment edit test now asserts stored UTC and configured local time separately. The focused test passed; Pint passed. Full suite: 233 passed, 4 failed, 0 errors, 2 skipped. Remaining failures are email verification and three dashboard assertions.
- [x] Missing tests: user model now implements Laravel `MustVerifyEmail`; all five email verification tests pass. Pint passed. Full suite: 234 passed, 3 failed, 0 errors, 2 skipped; the remaining failures are dashboard assertions.
- [x] UI and translations: added English/Georgian catalog keys and replaced the reported finance, two-factor, recovery-code, and required-badge literals. Translation parity passed; Pint passed. Full suite remains 234 passed, 3 failed, 0 errors, 2 skipped.
- [x] Performance: purchasing inventory report batch-loads stock movements. Purchasing report tests passed (7); Pint passed. Full suite: 235 passed, 3 failed, 0 errors, 2 skipped; the remaining failures are dashboard assertions.
- [x] Performance: expense history is paginated, with full-history count and decimal-safe total. Expense tests passed (6); Pint passed. Full suite: 236 passed, 3 failed, 0 errors, 2 skipped; remaining failures are dashboard assertions.
- [x] UI: service edit route opens the existing editor for the requested service instead of the static sample page. Service tests passed (6); Pint passed. Full suite: 237 passed, 3 failed, 0 errors, 2 skipped.
- [x] Test stability: dashboard tests with fixed dates use the custom period instead of wall-clock “today”. Dashboard tests passed (7); Pint passed. Full suite now passes: 240 passed, 2 skipped.
- [x] Missing tests: Zap schedule sync has direct regression coverage for local schedule times, update replacement, cancellation removal, and explicit removal. Both tests passed; Pint passed. Full suite: 242 passed, 2 skipped.
- [x] Laravel/Livewire conventions: moved the reported component read queries into Query classes; service material stock quantities are batched. Focused feature tests passed (30); Pint passed. Full suite: 242 passed, 2 skipped.
- [x] Money storage and arithmetic: migrated 15 amount/rate columns to integer minor units or scaled FIFO unit-cost integers; retained integer SQL `SUM`, preserved legacy amounts, and rounded final service cost half-up to cents. Five focused migration/money tests and 104 focused finance, purchase, appointment, report, and FIFO tests passed; Pint passed. Full suite: 247 passed, 2 skipped.
- [x] Stock manual decreases: FIFO write-offs now link to the stock movement, with an optional batch selector. Excess stays negative and uncosted, and write-offs do not enter service costs. Inventory tests passed (16); Pint passed. Full suite: 252 passed, 2 skipped.
- [x] Laravel/Livewire form consistency: moved product, service, and expense state/rules into typed Form objects, including service materials. Form consistency tests and 31 focused inventory, service, and expense tests passed; Pint passed. Full suite: 255 passed, 2 skipped.
- Commits: `a892d46`, `f78ef9e`, `c131de5`, `62cea96`, `0944cd0`, `5fba5f7`, `7889938`, `1758d40`, `c73e639`, `39a060b`, `879aebb`, `a99c8ec`, `46a9a0b`, `986fcc1`, `5d0da6e`, `00b55b0`, `3727246`, `965dd82`.
- Withdrawn after clarification: charge allocations may exceed the current/default appointment charge; the excess remains a charge, not an automatic tip.
- Remaining actionable findings: 2.
- Approved decisions implemented so far: integer minor units use unsigned storage where values cannot be negative and signed storage for client-credit ledger movements; v1 remains EUR-only with no currency or office columns. Manual decreases use FIFO write-off allocations or the selected batch and do not change past service costs.
