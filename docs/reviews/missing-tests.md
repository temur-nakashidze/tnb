# Missing tests and test-suite failures

## Findings

### High — Three calendar tests call a removed query method

- **File and lines:** `tests/Feature/CalendarQueryTest.php:30-34,62-63,88`
- **Reproduce:** Run `php artisan test --compact`; these three tests error with `Call to undefined method App\Queries\Calendar\CalendarQuery::events()`.
- **Smallest fix:** Rewrite these tests against the current calendar query contract and assert the resulting date range, status filtering, and cancelled appointment behavior. Keep the tests; do not skip or delete them.
- **Phase 2:** Updated the three tests to exercise the current day-calendar contract, including localized time, status filtering, and cancelled appointment behavior. All three pass.

### High — Appointment time conversion is not tested against the configured timezone

- **File and line:** `tests/Feature/AppointmentEditTest.php:24-36`
- **Reproduce:** Run `php artisan test --compact`; the test expects the stored timestamp to format as local `11:00`, while the action converts the supplied local time to UTC and the assertion sees `07:00`.
- **Smallest fix:** Add an assertion for the stored UTC timestamp and a separate assertion for the localized display time under the configured timezone. Confirm the intended input contract before changing application behavior.
- **Phase 2:** Updated the regression test to assert the stored UTC value and the configured local-time value separately. The test passes without changing appointment behavior.

### High — Unverified-user route behavior has a failing regression test

- **File and lines:** `tests/Feature/Auth/EmailVerificationTest.php:21-26`
- **Reproduce:** Run `php artisan test --compact`; the request to `appearance.edit` returns HTTP 200 instead of redirecting to `verification.notice`.
- **Smallest fix:** Verify the route’s intended `verified` middleware behavior and correct the route or test accordingly; retain a regression assertion for the chosen behavior.
- **Phase 2:** Implemented Laravel’s `MustVerifyEmail` contract on the user model. Existing verification feature tests now pass (5 tests), including the unverified-route redirect assertion.

### Medium — Zap schedule synchronization has no direct regression coverage

- **File and lines:** `app/Actions/Appointments/SyncAppointmentSchedule.php:12-29`; no corresponding test exists under `tests/`.
- **Reproduce:** Search the test suite for `SyncAppointmentSchedule`, Zap schedule creation, or appointment schedule records; there are no matches. Create, edit, cancel, complete, and delete paths call this action, but no test verifies the schedule is created, updated, or removed.
- **Smallest fix:** Add focused feature coverage using the installed Zap APIs for scheduled appointment creation/update and status transitions that remove schedules. Include the action’s relevant failure path if supported by the package contract.
- **Phase 2:** Added feature tests for localized schedule creation, replacement on update, cancellation removal, and explicit removal. Both schedule-sync tests pass.

## Baseline

The requested full test run reported 223 passed, 2 failed, 3 errors, and 2 skipped. Pint check mode passed. No test files were changed during this review.

## Additional test stability fix found during Phase 2

### Dashboard date-range tests depended on the machine’s current local day

- **File and lines:** `tests/Feature/DashboardQueryTest.php:67-71,141,232`.
- **Reproduce:** Run the tests after midnight in the configured timezone while they pass a fixed December 25 range with the `today` period. The dashboard correctly evaluates the actual current date, so the fixed-date assertions return zero.
- **Smallest fix:** Use the `custom` period for assertions against fixed dates.
- **Phase 2:** Updated the three tests; dashboard query tests pass independently and the full suite passes.
