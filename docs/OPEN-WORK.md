# Open work

> **Audience:** Contributors, the Hub Director, project managers · **Last verified:** 2026-12-03 against branch `chore/td-cleanup-and-setup-guide`
> **Related:** [Technical debt register](12-maintenance/technical-debt-register.md), [Product roadmap](13-product-and-business/product-roadmap.md), [Contributing](../CONTRIBUTING.md), [Project handover](12-maintenance/project-handover.md)

This page lists everything still to do, grouped by who has to act. Each item links to its detail. To take a development item, say so on its GitHub issue (or open one), then follow [CONTRIBUTING.md](../CONTRIBUTING.md).

## 1. For the owner and the Hub (no code needed)

These need an account owner or a decision. Nothing in the code can do them. [SETTINGS.md](SETTINGS.md) walks through items 1 to 5 step by step.

| # | Task | Why | Where |
| --- | --- | --- | --- |
| 1 | Paste the full environment settings into the Render web service (`DB_CONNECTION=pgsql`, `DB_URL`, `APP_DEBUG=false`, SMTP, `SEED_PASSWORD`, `BLOCK_DEFAULT_PASSWORDS=true`). | Until then the site loses all data on every deploy and shows debug pages. | [SETTINGS.md §3](SETTINGS.md#3-render) |
| 2 | Change the database password in Render, then update `DB_URL`. | The password was shared in a chat. | [SETTINGS.md §3.3](SETTINGS.md#33-rotate-the-database-password) |
| 3 | Create an S3 or Cloudflare R2 bucket and set `DOCUMENTS_DISK=s3`, `GALLERY_DISK=s3` and the `AWS_*` values. | Uploaded PDFs and photos are lost on every deploy without it. | [SETTINGS.md §2](SETTINGS.md#2-cloudflare-r2-file-storage), TD-016 |
| 4 | Move the database to a paid plan, or set up backups, before day 30. | Render's free PostgreSQL expires 30 days after creation. | [SETTINGS.md §3.5](SETTINGS.md#35-database-plan-and-backups) |
| 5 | Protect `main` in GitHub (pull requests, required checks, CODEOWNERS review) and turn on "Wait for CI" in Render. | A failing build can currently reach the live site. | [SETTINGS.md §4](SETTINGS.md#4-github), TD-014 |
| 6 | Decide how long to keep the audit log and deleted records, then set `RETENTION_AUDIT_LOG_DAYS` and `RETENTION_DELETED_RECORDS_DAYS`. | Until then they are kept forever (read notifications already go after 180 days). | [data-retention](07-database/data-retention.md) |
| 7 | Get the Privacy and Terms pages reviewed by UEW's legal office, then edit them under Workspace → Pages. | They are drafts. | [content-management](03-administration/content-management.md) |
| 8 | At launch: `SEED_DEMO_DATA=false` on a fresh database, and `SEARCH_INDEXING=true`. | Removes the demo accounts and lets search engines list the site. | [production-deployment](09-deployment-and-operations/production-deployment.md) |
| 9 | Capture screenshots for the user guides. | The guides describe screens in words only. | [screenshot-plan](02-user-guide/screenshot-plan.md) |

## 2. For developers

| # | Task | Size | Where |
| --- | --- | --- | --- |
| 1 | Raise test coverage from 91.89% towards full (the CI gate is at 91%), and try mutation testing (AmaliTech §9). | Medium | TD-028 |
| 2 | Browser tests for creating a programme, publishing a post, uploading photos and sending a broadcast. | Medium | [end-to-end-testing](10-testing-and-quality/end-to-end-testing.md) |
| 3 | An OpenAPI description of API v2, generated from the resource classes. | Medium | [api-overview](06-api-reference/api-overview.md) |
| 4 | Partner portal: a sponsor view per programme (partners can already download their projects as Excel or CSV). | Medium | [partner-portal](02-user-guide/feature-guides/partner-portal.md) |

## 3. Good first issues

Small, self-contained tasks for a first contribution:

- Add a test for an untested branch shown in the CI coverage report.
- Write one missing browser test from the list above.
- Pick a page under `docs/` marked "Requires confirmation" and confirm or correct it.
- Add a missing factory (`Album`, `Broadcast`, `ContactMessage`, `Page` or `ProgressReport`) and use it in an existing test.

## Recently finished

The items below were on this list and are now done. Details are in the [technical debt register](12-maintenance/technical-debt-register.md) and the [changelog](DOCUMENTATION-CHANGELOG.md).

- Designed error pages, request references, and Workspace → System health.
- Website content editor for every public page.
- Permission groups defined by the Hub Director.
- Partner and sponsor portal with dashboards.
- Live notification bell.
- Authenticated API v2 with personal access tokens, a deletions feed for app sync, and cursor validation.
- Exports of the portfolio and Hub report as CSV, Excel or PDF; partner project downloads; e-mail changes for every account; charts on the staff, member and partner dashboards.
- Daily data pruning (hub:prune), an empty static-analysis baseline, a coverage gate in CI, no boolean switch arguments, and the tester password removed from git history.
- Restoring deleted items, forced password changes, member data export and erasure, the review state machine and re-applying after withdrawal.
