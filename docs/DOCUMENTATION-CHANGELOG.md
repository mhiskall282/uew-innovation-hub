# Documentation Changelog

> **Audience:** Maintainers · **Last verified:** 2026-12-03 against branch `chore/td-cleanup-and-setup-guide`
> **Related:** [Documentation portal](README.md), [Coverage matrix](DOCUMENTATION-COVERAGE.md), [Final report](DOCUMENTATION-FINAL-REPORT.md)

This log records what was documented, updated and verified, newest first. Add an entry whenever a page changes because the code changed.

## 2026-12-03: Dependency updates and portal dashboards (branch `chore/dependency-updates-and-portal-dashboards`)
### Updated
- [User management](03-administration/user-management.md), [Administrative workflows](03-administration/administrative-workflows.md) and [Partner portal](02-user-guide/feature-guides/partner-portal.md): new accounts get an invitation e-mail with a 72-hour set-password button; no password is shared; first sign-in opens the person's settings page.
- [Partner portal](02-user-guide/feature-guides/partner-portal.md): dashboard charts and the Excel or CSV project download.
- [Open work](OPEN-WORK.md): the partner download is done.

## 2026-12-03: Exports in three formats, e-mail changes for everyone, dashboard charts (branch `feature/exports-email-change-dashboard`)
### Added
- [`CLOUDFLARE-R2-SETUP.md`](CLOUDFLARE-R2-SETUP.md): fix the DOCUMENTS_DISK and GALLERY_DISK warnings with a free Cloudflare R2 bucket, with costs, a local key test and troubleshooting. The dashboard warning now points to it.
- [Exports and e-mail changes](02-user-guide/feature-guides/exports-and-email-changes.md): portfolio and Hub report as CSV, Excel or PDF; changing and verifying an e-mail address from any account.
### Updated
- Permission labels, FAQ, profile guide, staff guide, data flow and feature inventory for the new export formats and self-service e-mail changes.
- [Technical debt register](12-maintenance/technical-debt-register.md) and [CI/CD pipeline](09-deployment-and-operations/ci-cd-pipeline.md): the coverage gate minimum is 91% (line coverage 91.89%).

## 2026-12-03: Technical debt cleanup and owner setup guide (branch `chore/td-cleanup-and-setup-guide`)

### Added

- [`SETTINGS.md`](SETTINGS.md): owner setup guide for Cloudflare R2, Render and GitHub, the settings that live in hosting dashboards and that no commit can change.
- [`OPEN-WORK.md`](OPEN-WORK.md): what is left, grouped by who can do it (owner decisions, development work, good first issues).

### Updated

- [Branching strategy](05-developer-guide/branching-strategy.md): rewritten for short-lived branches and pull requests into `main`.
- Deployment and CI pages ([CI/CD pipeline](09-deployment-and-operations/ci-cd-pipeline.md), [Production deployment](09-deployment-and-operations/production-deployment.md) and related pages): `render.yaml` now deploys `main` only after CI passes (`autoDeployTrigger: checksPass`), and CI has a coverage gate (`scripts/coverage-gate.php`) that fails when line coverage drops below `tests/coverage-minimum.txt`.
- [Technical debt register](12-maintenance/technical-debt-register.md): TD-015, TD-021, TD-022, TD-023 and TD-024 resolved, TD-028 added.
- [Environment configuration](09-deployment-and-operations/environment-configuration.md): `RETENTION_READ_NOTIFICATIONS_DAYS`, `RETENTION_AUDIT_LOG_DAYS`, `RETENTION_DELETED_RECORDS_DAYS`, `LEAKED_PASSWORD_SHA256`, `API_TOMBSTONE_DAYS`, `RUN_SCHEDULER` and `CONTAINER_ROLE` added, with a link to the owner setup guide for R2 and Render.
- [Data retention](07-database/data-retention.md): pruning is implemented. `hub:prune` runs daily at 02:30 with the `RETENTION_*` periods, and `model:prune`, `queue:prune-failed` and `queue:prune-batches` clean up codes, tombstones, tokens, error events and failed jobs. Restore through Deleted items and member self-service export and erasure are recorded.
- API reference ([Authentication](06-api-reference/authentication.md), [Endpoints](06-api-reference/endpoints.md), [Examples](06-api-reference/request-response-examples.md)): personal access tokens (`uewh_` prefix, SHA-256 hashes in `api_tokens`, abilities per role), the four `/api/v2/me` routes, the public `/api/v2/deletions` feed, and invalid cursors now returning `422`. Route count 28 to 33.
- Root `README.md`, `docs/README.md` and `CONTRIBUTING.md`: links to the owner setup guide, open work and branching strategy. README feature list updated for the partner portal, permission groups, website content editor, System health, live notification bell, API tokens and daily pruning. Stale test count removed.

## 2026-11-30: Full documentation exercise

### Added

- `docs/README.md`: central portal with role-based reading paths, a section index, conventions and known limitations.
- 159 pages in 13 numbered sections:

| Section | Pages | Notes |
| --- | --- | --- |
| [01 Project overview](01-project-overview/project-overview.md) | 8 | Plain-language overview, scope, technology versions, glossary |
| [02 User guide](02-user-guide/getting-started.md) | 20 | 11 guides, 9 feature guides, a screenshot plan (38 screens) |
| [03 Administration](03-administration/administrator-overview.md) | 10 | Staff accounts, roles, settings, content, audit log, CLI tasks |
| [04 Architecture](04-architecture/system-architecture.md) | 14 | 15 ADRs, dependency map, lifecycle and flow diagrams |
| [05 Developer guide](05-developer-guide/developer-onboarding.md) | 19 | Set-up on Windows and Unix, standards, testing, debugging |
| [06 API reference](06-api-reference/api-overview.md) | 8 | v1 and v2, 28 routes, v1-to-v2 migration table |
| [07 Database](07-database/database-overview.md) | 10 | 30 tables, 3 ER diagrams, 29 foreign keys, backups |
| [08 Security](08-security/security-overview.md) | 12 | Controls, honest gaps, STRIDE threat model, incident response |
| [09 Deployment and operations](09-deployment-and-operations/deployment-overview.md) | 14 | Canonical environment variable reference, Render, Docker, CI/CD |
| [10 Testing and quality](10-testing-and-quality/testing-strategy.md) | 10 | Test inventory, coverage gaps, QA checklist |
| [11 Troubleshooting](11-troubleshooting/troubleshooting-overview.md) | 10 | Symptoms, causes, diagnostics, fixes |
| [12 Maintenance](12-maintenance/maintenance-overview.md) | 14 | Technical debt register, dependency status, handover |
| [13 Product and business](13-product-and-business/product-overview.md) | 10 | Requirements labelled Implemented, Inferred or Proposed |

- `DOCUMENTATION-COVERAGE.md`, `DOCUMENTATION-FINAL-REPORT.md` and this changelog.

### Updated

- Root `README.md`: links to the portal and the API versions.
- `docs/architecture.md`, `docs/api.md`, `docs/deployment.md`, `docs/security.md`: a note at the top points to the newer numbered sections. Their content is unchanged.
- `docs/05-developer-guide/testing-guide.md`: test count (197), commit reference, and literal test passwords replaced with references to where they are defined.
- Garbled characters (text saved in the wrong encoding) repaired in 4 pages.

### Code changes made during the exercise (and documented)

These came from the review and from the request for a versioned, scalable API.

| Commit | Change |
| --- | --- |
| `e68fca3` | API v2 added (cursor pagination, `updated_since`, ETag/304, machine-readable error codes, `/reference`, `/albums`). v1 frozen. Version index at `/api`, Deprecation and Sunset headers, `config/api.php`. |
| `d1296b1` | Failed broadcast state; CSV exports audited; audit log filter covers all 18 areas; container upload limits fit gallery uploads; announcement e-mails no longer pre-ticked; password hints match the rule; no capacity query per programme; Node version pinned; duplicate seeder check removed. |
| Docs commit (this exercise) | `/up` also checks the database; CORS exposes API headers to browser apps; v1 honours `API_CACHE_SECONDS`; one API docs URL default; `.env.example` lists the remaining API and container variables. |

### Verified

- Every one of the 163 planned files exists, and no unplanned file is in a numbered section.
- Internal links and anchors in 171 Markdown files resolve (checked by script).
- All 51 Mermaid diagrams parse with Mermaid 11 in a headless browser.
- Referenced source paths exist, apart from files that are generated at run time (`public/hot`, the config cache) or labelled as recommended (`.github/dependabot.yml`, the worked "Testimonial" example).
- No real `.env` secret value, `APP_KEY`, AWS key, private key, GitHub token or the historic tester password appears in any page.
- API pages checked against `php artisan route:list --path=api` (28 routes) and the API tests.
- Database pages checked against a schema dump of a fresh migration run.
- PHPUnit: 197 tests pass. Pint passes.
