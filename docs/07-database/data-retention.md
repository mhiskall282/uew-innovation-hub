# Data Retention

> **Audience:** Operators, developers, data protection contacts · **Last verified:** 2026-12-03 against branch `chore/td-cleanup-and-setup-guide`
> **Related:** [Tables and columns](tables-and-columns.md), [Entity relationships](entity-relationships.md), [Backup and restore](backup-and-restore.md), [Audit and monitoring](../03-administration/audit-and-monitoring.md), [Data protection](../08-security/data-protection.md), [Technical debt register](../12-maintenance/technical-debt-register.md)

This page records what the code keeps, what it deletes, and when. It describes behaviour that exists today. Pruning is implemented. The scheduler (`routes/console.php`) runs `php artisan hub:prune` daily at 02:30 (see [Daily pruning with `hub:prune`](#daily-pruning-with-hubprune)), and Laravel's `model:prune` runs daily at 02:00 for models that define `prunable()`. Where no period is defined, this page says so and marks the gap. It does not invent periods.

## Summary

| Data | What happens today | Deleted automatically |
| --- | --- | --- |
| Projects, publications, posts, programmes | Soft deleted (`deleted_at`). Kept forever unless `RETENTION_DELETED_RECORDS_DAYS` is set above 0. | Only when a period is set |
| Legacy grant applications | Kept. The model supports soft delete, and the purge covers soft-deleted rows. | Only when a period is set |
| Members and staff accounts | Staff can be hard deleted by the Hub Director. Members can erase (anonymise) their own account from the portal profile. | No |
| Programme applications, messages, progress reports, achievements | Kept while the account exists. Removed by cascade when the account is hard deleted. | No |
| Verification codes | Expire after 10 minutes. Rows expired or consumed for more than a day are pruned. | Yes, by `model:prune` |
| Sessions | Expire after `SESSION_LIFETIME` minutes (default 120), swept by Laravel | Yes, by Laravel's session garbage collection |
| Notifications | Read notifications are removed after `RETENTION_READ_NOTIFICATIONS_DAYS` (default 180). Unread ones are kept. | Yes, by `hub:prune` |
| Audit log (`activity_logs`) | Append-only. Kept forever unless `RETENTION_AUDIT_LOG_DAYS` is set above 0. | Only when a period is set |
| Failed jobs | Removed after 30 days (720 hours) | Yes, by `queue:prune-failed` |
| Gallery photo files | Deleted from the disk when the photo or album is deleted | On delete only |
| Uploaded documents | Deleted on replace or "remove". Kept when the record is soft deleted. | On replace only |
| Cache and rate-limit counters | Expire by time | Yes (expired entries are removed when read) |
| API tombstones and API tokens | Tombstones are removed after `API_TOMBSTONE_DAYS` (default 180). Expired tokens are removed 30 days after expiry. | Yes, by `model:prune` |
| Resolved error events | Removed 90 days after they were last seen | Yes, by `model:prune` |

## Soft deletes

Five models use `SoftDeletes`: `Project`, `Publication`, `Post`, `Program` and `GrantApplication`. "Delete" in the staff workspace for the first four sets `deleted_at`. The row, its relationships and its files stay in the database.

| Model | Delete action | Side effects | Restore in the interface |
| --- | --- | --- | --- |
| `Project` | `ProjectService::delete` writes `project.deleted` ("Archived project") | The report file is kept "so the record can be restored" (comment in the service). Partner links stay. | Deleted items |
| `Publication` | `PublicationService::delete` writes `publication.deleted` | The PDF stays on the documents disk. | Deleted items |
| `Post` | `PostService::delete` | Slug stays reserved. | Deleted items |
| `Program` | `ProgramService::delete` writes `program.deleted` | Applications, badges, albums and broadcasts keep pointing at it. Relations use `withTrashed()` so titles still show. | Deleted items |
| `GrantApplication` | No code path soft deletes it | Kept for review history. | Deleted items |

What this means in practice:

- **Restore is in the workspace.** The Deleted items screen (`/workspace/deleted-items`, `RecycleBinController`) lists soft-deleted records the user may delete and restores them. Every restore is audited. The page needs the `recycle-bin.view` permission.
- **Purging is off by default.** When `RETENTION_DELETED_RECORDS_DAYS` is above 0, `hub:prune` permanently removes soft-deleted records older than that many days.
- **Slugs of soft-deleted rows stay reserved.** `HasUniqueSlug` includes trashed rows in its check, so a new item with the same title gets `-2`.
- **Foreign key cascades do not fire.** `ON DELETE CASCADE` on `program_applications.program_id` runs only when the programme row is physically deleted.
- **Hidden from the public.** Soft-deleted projects and posts disappear from the website, sitemap and API because Eloquent excludes them. Direct links to their documents return 404 for the same reason.

## Hard deletes

These actions remove rows permanently.

| Record | Who and how | Conditions and side effects |
| --- | --- | --- |
| Staff user | `UserService::delete` (Hub Director, `UserPolicy::delete`) | Refuses to delete yourself or the last active Hub Director. Revokes the account's sessions first. Cascades to the user's verification codes, applications, progress reports and badges. Other links become `NULL`. See [entity-relationships.md](entity-relationships.md). Writes `user.deleted`. |
| Organisation | `OrganizationController::destroy` | Refused while the organisation is linked to any project. Writes `organization.deleted`. |
| Page | `PageController::destroy` | Removes the row. `PageSeeder` recreates the four default pages on the next container boot. See [seed-data.md](seed-data.md). |
| Contact message | `ContactMessageService::delete` | Removes the enquiry. Writes `message.deleted`. |
| Broadcast | `BroadcastController::destroy` | Only drafts. Sent and failed broadcasts are kept ("Sent broadcasts are kept for the record"). |
| E-mail template override | `EmailTemplateController` | Deletes the override row, which restores the default text. |
| Achievement | `EngagementService::revoke` | Subtracts its XP from the user and writes `achievement.revoked`. |
| Gallery photo | `GalleryService::deletePhoto` | Deletes both image files from the disk first, then the row. Writes `album.photo_deleted`. |
| Gallery album | `GalleryService::delete` | Deletes every photo file, then the folder `albums/<id>`, then the rows (photos cascade). Writes `album.deleted`. |

Staff have no delete action for members. `UserPolicy::deactivate` and `delete` require that the target `isStaff()`. Staff can unsubscribe a member from announcements (`MemberService::unsubscribe` sets `marketing_opt_in` to `0`). A member can erase their own account (see [Personal data and requests from individuals](#personal-data-and-requests-from-individuals)).

## Short-lived records

### Verification codes

`verification_codes` rows are created by `VerificationService::issue`.

| Event | Effect on the row |
| --- | --- |
| Issued | `expires_at` is 10 minutes ahead (`EXPIRY_MINUTES`). The code is stored as a bcrypt hash. |
| A new code is requested | Earlier unused codes for the same user and purpose get `consumed_at = now()`. A request is throttled to one per 60 seconds. |
| Correct code or valid link | `consumed_at` is set. A link is checked inside a row lock and works once. |
| Five wrong guesses (`MAX_ATTEMPTS`) | `consumed_at` is set, the code is burned. |
| Expired | `expires_at` is in the past. The row is ignored until `model:prune` removes it. |

`VerificationCode::prunable()` selects rows that expired, or were consumed, more than one day ago. The daily `model:prune` run (02:00) deletes them. The rows hold only a hash, a purpose and timestamps, and they are also removed when the user is deleted.

### Sessions

`SESSION_DRIVER=database` (the default in `config/session.php`, `.env.example` and `render.yaml`). Laravel removes expired rows with its session sweeping lottery, configured as `[2, 100]` (about 2 requests in 100 trigger a sweep). Sessions last `SESSION_LIFETIME` minutes, 120 by default. Sessions are also deleted on demand:

- `UserService::revokeOtherSessions` on password change, password reset, deactivation, "sign out of other devices" and account deletion.
- The profile page lists up to 10 sessions for the signed-in user, with IP address and user agent.

### Notifications

`notifications` rows are created for members (badges, application and report updates). They are marked read with `read_at`. `hub:prune` deletes read notifications older than `RETENTION_READ_NOTIFICATIONS_DAYS` days (default 180). Unread notifications are kept. Member erasure deletes the member's notifications. There is no foreign key, so hard deleting a staff account leaves its notifications behind. **Gap:** no cleanup when a staff account is deleted.

### Failed jobs

`failed_jobs` keeps every failed queue job with its serialised payload and exception text. `SendBroadcast` has `$tries = 1`, so a failed broadcast fails once, sets the broadcast to `failed` and writes `broadcast.failed` to the audit log. Queued e-mail jobs are retried up to 3 times by the worker started in `docker/entrypoint.sh` (`--tries=3`). The scheduler runs `queue:prune-failed --hours=720` daily at 02:15, so failed rows are removed after 30 days. Finished job batches are pruned after 168 hours (`queue:prune-batches`, 02:20). Until then the payload can contain recipient e-mail addresses and the e-mail text. Use `php artisan queue:retry` to retry a failed job sooner.

### Cache and rate limiting

`cache` rows carry an `expiration` and are removed when they are read after expiry. Entries that nobody reads again remain until the next `cache:clear`. The table holds metrics, settings, the footer links and rate-limiter counters, so it stays small.

## The audit log

`activity_logs` is the audit trail ([audit-and-monitoring.md](../03-administration/audit-and-monitoring.md)).

- It is **append-only by convention**. `AuditLogger::record` is the only writer. No code updates or deletes rows, and the database does not stop someone with direct access from doing so.
- It is **not pruned by default**. `RETENTION_AUDIT_LOG_DAYS` is `0` (keep forever). When it is set above 0, `hub:prune` deletes entries older than that many days. Pruning the log is a policy decision, so the Hub must choose it.
- It outlives its actors and subjects. `user_id` is set to `NULL` when an account is deleted, and `subject_type` and `subject_id` have no foreign key. The `description` text keeps the person's name or e-mail address, for example "Deleted staff account for Jane Doe" or "Incorrect reset_password code for jane@example.com". So deleting a user does not remove their name from the log.
- It stores IP addresses (`ip_address`) and, in `properties`, field-level changes. Passwords and remember tokens are recorded as `changed`, never as values.
- It is backed up with the database and is deleted only when the database is.

**Gap:** the privacy notice says records are kept "for the period required by university policy". The code default keeps the audit log forever until the Hub sets `RETENTION_AUDIT_LOG_DAYS`. There is no procedure for removing a person's name from audit entries.

## Files outside the database

| Files | Created by | Deleted by |
| --- | --- | --- |
| Project reports (`reports/`) and publication PDFs (`publications/`) | `ProjectService`, `PublicationService` through `DocumentStorage` | Replacing the file, ticking "remove", or `DocumentStorage::delete`. **Not** deleted on soft delete. |
| Files attached to applications (`applications/`) | `ApplicationService::save` | Replaced by a new upload to the same field. **Not** deleted when the application is withdrawn, or when the row is removed by a cascade. |
| Legacy proposals (`proposals/`) | The old system | The `proposals` folder resolves to `reports/` in `DocumentStorage::LEGACY_FOLDERS`. No current code deletes them. |
| Gallery photos (`albums/<id>/`) | `GalleryService::addFromPath` | `GalleryService::deletePhoto` and `GalleryService::delete`, which delete the files before the rows. |

A cascade delete (for example deleting a staff account that also owns applications) removes the rows but leaves application files orphaned on the disk. **Gap:** no job finds files that no row refers to.

## Personal data and requests from individuals

The privacy page created by `PageSeeder` says people can "ask us to correct or delete your data by e-mailing" the Hub contact address, and that records are kept "while your account is active and for the period required by university policy".

What the code provides today:

| Need | Support in the application |
| --- | --- |
| Member edits their profile | Yes (portal profile page). |
| Member unsubscribes from announcements | Yes (signed link and preference). |
| Member exports their own data | Yes. `GET /profile/export` in the portal returns a JSON file (`MemberDataService::export`). |
| Member deletes their own account | Yes. `DELETE /profile` needs the current password and the word `DELETE`. `MemberDataService::erase` anonymises the account instead of deleting rows. It deletes draft applications and their uploads, notifications and one-time codes, and keeps submitted applications and the audit trail. |
| Staff delete a member account | No. The policy allows deleting staff only. |
| Staff anonymise a member | No. |

Older audit entries keep the person's name in their `description` text after erasure. > **Requires confirmation:** the Hub's procedure for erasure requests under the Data Protection Act, 2012 (Act 843) from people who cannot use the self-service delete, and who approves them.

## Daily pruning with `hub:prune`

`php artisan hub:prune` (`app/Console/Commands/PruneRetainedData.php`) applies the periods in `config/hub.php` under `retention`. The scheduler runs it daily at 02:30. A period of `0` means keep forever.

| Data | Variable | Default | Rule |
| --- | --- | --- | --- |
| Read notifications | `RETENTION_READ_NOTIFICATIONS_DAYS` | `180` | Deletes notifications with `read_at` older than the period. Unread ones stay. |
| Audit log | `RETENTION_AUDIT_LOG_DAYS` | `0` (keep forever) | Deletes `activity_logs` rows older than the period. |
| Deleted records | `RETENTION_DELETED_RECORDS_DAYS` | `0` (keep forever) | Force deletes soft-deleted projects, programmes, posts, publications and grant applications whose `deleted_at` is older than the period. |

- `php artisan hub:prune --dry-run` prints how many rows each rule would remove and deletes nothing.
- When it removes anything, the command writes a `settings.data_pruned` entry to the audit log with the counts.
- The audit log and deleted records default to forever because they are evidence. The Hub must choose a shorter period by setting the variable. See [Environment configuration](../09-deployment-and-operations/environment-configuration.md).
- The scheduler starts in the web container unless `RUN_SCHEDULER=false`. It can also run as a separate `CONTAINER_ROLE=scheduler` service.

Other scheduled cleanup (`routes/console.php`):

| Time | Command | Removes |
| --- | --- | --- |
| 02:00 | `model:prune` | Verification codes expired or consumed more than 1 day ago, API tombstones older than `API_TOMBSTONE_DAYS`, API tokens expired more than 30 days ago, resolved error events not seen for 90 days |
| 02:15 | `queue:prune-failed --hours=720` | Failed jobs older than 30 days |
| 02:20 | `queue:prune-batches --hours=168` | Finished job batches older than 7 days |
| 02:30 | `hub:prune` | See the table above |

## Gaps and recommendations

| Gap | Impact | Recommended, not implemented |
| --- | --- | --- |
| Audit log and deleted records default to forever | Names and IPs kept without a limit | Decide the periods with the university, then set `RETENTION_AUDIT_LOG_DAYS` and `RETENTION_DELETED_RECORDS_DAYS`. |
| Notifications are not removed when a staff account is hard deleted | Orphan rows until the read-notification period passes (unread ones stay) | Delete a user's notifications with the user. Member erasure already deletes them. |
| Orphaned application files after cascades | Files outlive their records | A job to compare files with `program_applications.answers` and delete the rest. |
| No procedure for removing a person's name from audit entries | Erasure requests cannot reach the log | Write one with the data protection contact. |
| Free Render PostgreSQL expires after 30 days | Total data loss without a dump | See [backup-and-restore.md](backup-and-restore.md). |
