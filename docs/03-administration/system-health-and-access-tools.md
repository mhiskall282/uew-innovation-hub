# System health, website content, permission groups and deleted items

> **Audience:** Hub Director, Programme Officers · **Last verified:** 2026-12-02 against commit `37cb4f0`
> **Related:** [Administrator overview](administrator-overview.md), [Role and permission management](role-and-permission-management.md), [Content management](content-management.md), [Audit and monitoring](audit-and-monitoring.md)

This page covers four workspace tools added in December 2026. Each section says who can use the tool, where to find it, and what to do with it.

## System health

**Who:** anyone with *Change site settings* (the Hub Director). **Where:** Workspace → Administration → **System health**.

It shows, live:

| Section | What it tells you | What to do |
| --- | --- | --- |
| Checks | Whether the database, cache, queue, scheduler and both storage disks work | A red card says what failed. "Scheduler: no run recorded" means `RUN_SCHEDULER` is off. |
| Settings that need attention | Risky hosting settings, such as debug mode on, SQLite on a wiped disk, the log mailer or demo passwords | Each has a **Fix** line naming the setting to change on Render. |
| Server errors | Every server error, grouped, with how many times it happened, when, on which page, and the reference shown to the user | When someone quotes a reference (for example `3f9c21ab`), find it here. Click **Resolved** once fixed; it reopens if it happens again. |
| Failed background jobs | E-mails and broadcasts that could not be sent | Fix the cause (usually SMTP settings), then **Retry**, or **Discard**. |

The same configuration checks run at every deploy (`php artisan hub:doctor` in the boot log) and appear as a warning on the Hub Director's dashboard.

## Website content

**Who:** *Edit website pages* (Programme Officers, Hub Director). **Where:** Workspace → Website → **Website content**.

1. Pick a page on the left: Homepage, Focus areas, Programmes, Projects, Publications, News, Gallery, Partners, Community, Contact or Footer.
2. Each box shows the standard wording in grey. Type to replace it.
3. Click **Save**. The public site changes straight away.

To go back to the standard wording, empty the box and save. Text is plain: HTML and scripts are shown as text, never run. Longer pages (About, FAQ, Privacy, Terms) are edited under **Pages**. Every save is in the audit log.

## Permission groups

**Who:** *Manage staff accounts and roles* (the Hub Director). **Where:** Workspace → Administration → **Permission groups**.

A group adds permissions to chosen staff without changing their role. A person has everything their role allows plus everything their groups allow.

1. Click **New group** and give it a name, for example "Gallery publishers".
2. Tick the permissions it adds. Gold ones (manage staff, settings, the audit log, deleting projects) let people change access or data for everyone, so use them sparingly.
3. Tick the staff who belong to it, then save.

Members of the public and partner accounts can never join a group. Changes apply from the person's next page load. Deleting a group removes its extra permissions at once. The audit log records exactly which permissions and members were added or removed.

## Deleted items

**Who:** anyone allowed to delete at least one type of record. **Where:** Workspace → Administration → **Deleted items**.

Archived projects, programmes, posts, publications and legacy grant applications are listed here. **Restore** puts the record back exactly as it was. You only see the types you are allowed to delete, and every restore is audited.

## How it works

| Tool | Code | Tests |
| --- | --- | --- |
| System health | `app/Services/SystemHealth.php`, `app/Support/ErrorTracker.php`, `app/Support/DeploymentChecks.php` | `tests/Feature/ErrorHandlingTest.php` |
| Website content | `app/Support/SiteContent.php` (the registry), `site_content()` in `app/helpers.php` | `tests/Feature/Workspace/SiteContentTest.php` |
| Permission groups | `app/Services/PermissionGroupService.php`, `User::effectivePermissions()` | `tests/Feature/Workspace/PermissionGroupTest.php` |
| Deleted items | `app/Support/RecycleBin.php`, `app/Http/Controllers/Workspace/RecycleBinController.php` | `tests/Feature/TechnicalDebtFixesTest.php` |

To make more public text editable, add an entry to `SiteContent::fields()` and print it with `{{ site_content('key') }}`. Nothing else is needed.
