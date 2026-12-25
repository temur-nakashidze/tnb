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

Findings by severity: 10 high, 10 medium, 1 low. All findings are listed in the linked area reports above. No application or test code was changed during Phase 1. The user approved Phase 2.

## Phase 2 progress

- [x] Money: payment allocation cannot target another client’s appointment — added a regression test and client-scoped appointment existence validation. Focused test file passed (7 tests); Pint passed. Full suite: 224 passed, 2 failed, 3 errors, 2 skipped; remaining failures/errors match the initial baseline.
- [x] Money: payment refund cannot be attributed to another client — added a regression test and verified the refund allocation belongs to the submitted client. Focused test file passed (7 tests); Pint passed. Full suite: 225 passed, 2 failed, 3 errors, 2 skipped; remaining failures/errors match the initial baseline.
- Commits: `a892d46` payment allocation ownership; current refund fix pending commit.
- Remaining approved findings: 19. The charge-allocation limit finding is deferred pending business-rule clarification.
