# UI and translations review

## Findings

### High — Service edit route renders a static placeholder instead of the selected service

- **File and lines:** `resources/views/pages/services/⚡edit.blade.php:11-55`.
- **Convention:** Reuse the existing working service screens and show persisted, localized application data. This route currently renders hard-coded sample text and has no service model, query, or save action.
- **Docs reference:** [Laravel 13 localization](https://laravel.com/docs/13.x/localization) and Laravel Boost’s version-specific search confirm user-facing strings should resolve through translation files. The route and screen behavior were verified in the project source.
- **Reproduce:** Open the registered `services.edit` route for a real service. The page shows the fixed “Li” title and sample “Lip Filler” data regardless of the requested service ID.
- **Smallest fix:** Wire this existing screen to the requested service and its existing edit Actions/Queries, or route users to the already functional service screen until this screen is complete. Do not retain sample data in the production route.
- **Phase 2:** The edit route now redirects to the existing services screen with the requested service selected, and the existing edit modal opens. The dead sample screen is no longer served by this route; the service detail back link uses the registered services route. Feature tests cover the redirect and selected editor.

### Medium — User-facing strings bypass the English and Georgian catalogs

- **Files and lines:** `resources/views/pages/finances/⚡index.blade.php:97-100`; `resources/views/pages/auth/two-factor-challenge.blade.php:41-42,56`; `resources/views/pages/settings/⚡two-factor-setup-modal.blade.php:203`; `resources/views/components/appointments/⚡create-appointment-modal.blade.php:209`.
- **Convention:** Every user-facing string must use a key present in both `lang/en` and `lang/ka`.
- **Docs reference:** [Laravel 13 localization](https://laravel.com/docs/13.x/localization) describes resolving strings from language files. Laravel Boost confirmed the installed Laravel 13 documentation; the project’s existing `TranslationParityTest` checks catalog keys but does not detect literals in views.
- **Reproduce:** Switch the locale to Georgian and visit Finances, the two-factor challenge/setup, and appointment creation. The listed labels remain English because they are literal strings or use English sentence text as the translation key with no matching language catalog entry.
- **Smallest fix:** Add translation keys to both locale catalogs and replace the literals with those keys.
- **Phase 2:** Added English and Georgian keys and replaced the cited finance, two-factor, recovery-code, and appointment-required literals. Translation parity passes.

## Verified checks

- English and Georgian catalog files exist for the same groups, and `tests/Feature/Localization/TranslationParityTest.php` checks matching keys and non-empty values. The baseline full suite passed this test.
- All inspected page loops have `wire:key`; no UI loop-key finding was identified.

No UI or translation files were changed during this review.
