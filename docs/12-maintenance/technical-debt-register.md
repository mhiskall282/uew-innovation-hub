# Technical Debt Register

> **Audience:** Developers, maintainers, Hub Director · **Last verified:** 2026-12-03 against branch `chore/td-cleanup-and-setup-guide`
> **Related:** [maintenance-overview.md](maintenance-overview.md), [refactoring-guidelines.md](refactoring-guidelines.md), [security-maintenance.md](security-maintenance.md), [project-handover.md](project-handover.md), [../OPEN-WORK.md](../OPEN-WORK.md)

This is the canonical list of known issues, gaps and debt. Other pages link here instead of repeating items. Every open item was checked against the code on the date above. Fixed items stay in the resolved table so the history is visible.

Priority: **High** (fix before launch, or a data or security risk), **Medium** (fix within a quarter), **Low** (tidy-up).

## Open items

| ID | Area | Description | Evidence | Impact | Next step | Priority | Owner |
| --- | --- | --- | --- | --- | --- | --- | --- |
| TD-014 | Process | Render deploys `main` whether or not CI passed, and GitHub does not yet require a pull request. Work now happens on short-lived branches with CI (see [branching-strategy](../05-developer-guide/branching-strategy.md)). | `render.yaml` (`autoDeployTrigger: checksPass`, ignored by services created by hand), GitHub settings | A failing build can still reach the live site if someone pushes to `main` directly. | Owner action: follow [SETTINGS.md](../SETTINGS.md) sections 3.4 and 4.1 (Render "Wait for CI", GitHub branch protection). | High | Repository owner |
| TD-016 | Hosting | Render's free plan wipes the container disk on every deploy, and the free database expires 30 days after creation. `hub:doctor` and the dashboard warn about both. | `render.yaml`, `app/Support/DeploymentChecks.php` | Uploaded files are lost on each deploy; the database disappears after 30 days. | Owner action: follow [SETTINGS.md](../SETTINGS.md) sections 2 (Cloudflare R2) and 3.5 (database plan and backups). | High | Hub (hosting account) |
| TD-028 | Tests | The coverage gate exists but its minimum (`tests/coverage-minimum.txt`) is still `0`, and no mutation testing runs. The AmaliTech standard (§9) asks for full coverage with meaningful assertions. | `scripts/coverage-gate.php`, `.github/workflows/ci.yml` | A drop in coverage below the real figure is not caught yet. | Read the line coverage in the next CI summary, write it to `tests/coverage-minimum.txt`, and raise it as tests are added. Try Infection for mutation testing later. | Medium | Developers |
| TD-019 | Repository | `.phpunit.result.cache` and `test-results/` are git-ignored and not tracked. | `.gitignore` | None. Recorded so nobody checks again. | None. | Low | Verified, no action |
| TD-020 | Code | No `TODO` or `FIXME` comments exist in the code. Debt is tracked here instead. | Search over `app/`, `resources/`, `routes/` | None. | Keep it that way: add an ID here rather than a TODO. | Low | Verified, no action |

## Resolved

| ID | What was fixed | Commit | Evidence |
| --- | --- | --- | --- |
| TD-015 | A tester password was committed in `87df882`. It was removed from every commit by rewriting history, the app forces anyone who signs in with it to change it, and it is refused as a new password. | `chore/td-cleanup-and-setup-guide` | `app/Support/CompromisedPasswords.php`, `git log -S` returns nothing |
| TD-021 | `php artisan hub:prune` runs daily at 02:30. Read notifications go after 180 days; the audit log and deleted records are kept until the Hub sets `RETENTION_AUDIT_LOG_DAYS` and `RETENTION_DELETED_RECORDS_DAYS`. `--dry-run` shows what would go. | `chore/td-cleanup-and-setup-guide` | `app/Console/Commands/PruneRetainedData.php`, `tests/Feature/RetentionTest.php` |
| TD-022 | The static-analysis baseline is empty (200 findings at the start). Models declare relation generics and `@property` types, so new type errors fail CI. | `chore/td-cleanup-and-setup-guide` | `phpstan-baseline.neon` (`ignoreErrors: []`) |
| TD-023 | CI fails when line coverage drops below `tests/coverage-minimum.txt`. Raising the minimum is tracked as TD-028. | `chore/td-cleanup-and-setup-guide` | `scripts/coverage-gate.php` |
| TD-024 | Boolean switch arguments are gone from public service methods (AmaliTech §4.5): `activate()`/`deactivate()`, `notifyApplicant()`, a `BulkDecision` value object, and `saveDraft()`/`submit()`. | `chore/td-cleanup-and-setup-guide` | `app/Services/UserService.php`, `app/Support/BulkDecision.php` |
| TD-001 | `.user.ini` now documents that the Docker image ignores it, and its limits match `docker/php.ini`. | `6325c27` | `.user.ini` |
| TD-002 | Empty view folders removed. | `6325c27` | `resources/views/` |
| TD-003 | `composer.json` is named `uew/innovation-hub` with a real description. | `6325c27` | `composer.json` |
| TD-004 | Trusted proxies are read from `config/trustedproxy.php`, so they keep working after `config:cache`. | `6325c27` | `config/trustedproxy.php` |
| TD-005 | A scheduler prunes expired codes, failed jobs, job batches, tombstones, resolved errors and expired tokens, and writes a heartbeat that System health checks. | `6325c27`, `f47930d` | `routes/console.php`, `app/Services/SystemHealth.php` |
| TD-006 | One image runs as `web`, `worker` or `scheduler` (`CONTAINER_ROLE`), so background work can run in its own service. | `6325c27` | `docker/entrypoint.sh`, `render.yaml` |
| TD-007 | Workspace > Deleted items restores soft-deleted records. Restoring needs the same permission as deleting, and every restore is audited. | `6325c27` | `app/Http/Controllers/Workspace/RecycleBinController.php` |
| TD-008 | Staff must replace a password the Hub Director set; leaked and default passwords are refused. | `6325c27` | `app/Http/Middleware/EnsurePasswordIsCurrent.php` |
| TD-009 | Members can download their data, change their e-mail (with a code sent to the new address) and erase their account. | `6325c27` | `app/Services/MemberDataService.php` |
| TD-010 | Application decisions follow a state machine; a decision can be reopened but not rewound. | `6325c27` | `app/Enums/ApplicationStatus.php` (`nextStatuses()`) |
| TD-011 | Members can apply again after withdrawing while the programme is open; XP is awarded once. | `6325c27` | `ProgramApplication::canReapply()` |
| TD-012 | Parallel tests (`composer test:parallel`, paratest). | `6325c27` | `composer.json` |
| TD-013 | Larastan static analysis, a coverage job, Dependabot, CODEOWNERS, and PR and issue templates. | `6325c27` | `.github/`, `phpstan.neon` |
| TD-017 | API v2 has a deletions feed (`/api/v2/deletions`) for records that leave the API. | `6325c27` | `app/Models/Concerns/RecordsApiTombstones.php` |
| TD-018 | Staff messages to applicants are e-mailed, once per unread conversation. | `6325c27` | `app/Services/ConversationService.php` |
| TD-025 | Errors that were logged and then ignored are now reported to System health with their cause (AmaliTech §6.1 and §6.3). | `37cb4f0` | `app/Support/BestEffort.php` |
| TD-026 | Text in page descriptions and confirm dialogs was escaped twice, so quotation marks showed as `&quot;`. | `37cb4f0` | `resources/views/workspace/groups/index.blade.php` |
| TD-027 | The SQLite file was owned by root in the container, so every write failed with "readonly database". | `6325c27` | `docker/entrypoint.sh` |
| TD-R01 to TD-R12 | Failed broadcast state, audited CSV exports, full audit filter, upload limits, opt-in by default, password hints, no per-row capacity query and other fixes. | `d1296b1` | See [DOCUMENTATION-CHANGELOG](../DOCUMENTATION-CHANGELOG.md) |

## How to use this register

1. Found a problem? Add a row with the next free ID. Never reuse an ID.
2. When it is fixed, move the row to **Resolved** with the commit.
3. Review the register at the start of each quarter. See [maintenance-strategy.md](maintenance-strategy.md).
