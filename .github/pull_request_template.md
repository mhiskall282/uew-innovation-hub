## What and why

<!-- What does this change do, and what problem does it solve? Link the issue or TD-### item. -->

## How it was tested

<!-- Commands you ran and what you checked by hand (which roles, which pages). -->

- [ ] `php vendor/bin/pint --test`
- [ ] `php artisan test` (or `php vendor/bin/phpunit`)
- [ ] `php vendor/bin/phpstan analyse` (no new errors)
- [ ] `npm run build`
- [ ] Browser tests if the UI changed (`npm run test:e2e:chromium`)

## Checklist

- [ ] New behaviour has tests; access rules are covered for every role that should **and should not** have access.
- [ ] Migrations are additive and reversible (`migrate`, `migrate:rollback`, `migrate`).
- [ ] No secrets, real passwords or personal data in code, tests, fixtures or screenshots.
- [ ] API v1 responses are unchanged; v2 changes are additive (or a new version).
- [ ] Docs updated in the same PR (`docs/`), and `docs/DOCUMENTATION-CHANGELOG.md` has a line.
- [ ] If this fixes a register item, its row in `docs/12-maintenance/technical-debt-register.md` is moved to Resolved.

## Risk and rollback

<!-- What could break? How do we undo it (revert, feature flag, env var)? -->
