# Partner portal

> **Audience:** Funders, sponsors and partner organisations; Hub staff who invite them · **Last verified:** 2026-12-03 against branch `chore/dependency-updates-and-portal-dashboards`
> **Related:** [User roles and permissions](../user-roles-and-permissions.md), [Notifications](../notifications-guide.md), [API authentication](../../06-api-reference/authentication.md)

The partner portal lets a partner organisation follow the projects it supports, without asking the Hub for updates. It is read-only. Partners see only their own organisation's projects.

## What it does

| You can | Where |
| --- | --- |
| See every project your organisation is linked to, including ones not shown on the public site | **Overview** and **Projects** |
| Follow status, people reached against target, and funding | Each project page |
| Download project reports and publications | Each project page |
| See charts of your projects by status, reach against target, and reach per project | **Overview** |
| Download all your projects as Excel (.xlsx) or CSV: title, focus area, status, your role, dates, people targeted and reached, progress, grant amount, lead researcher, last update | **Overview** → **Download projects**, or **Projects** → **Download** |
| Get notified when a project changes status or reach, gets a new report, or your organisation is added to it | The bell, and **Notifications** |
| Update your organisation's website and contact e-mail | **Organisation & access** |
| Let an app or spreadsheet read your projects | **Organisation & access** → API tokens |

You cannot see other organisations' projects or edit anything in the staff workspace. To add or remove people from your organisation, contact the Hub. Downloads contain only what the project pages already show you, and each one is recorded in the Hub's audit log (`report.partner_projects_exported`). The **Organisation & access** page lists exactly what partner accounts can and cannot do.

## Getting an account (for partners)

1. The Hub sends you an invitation e-mail, "Reset your password", with a button and a 6-digit code.
2. Choose your own password. The Hub never sees or sets it.
3. Sign in at `/sign-in`. You land on your organisation's **Overview**.

If the e-mail has expired (after 10 minutes), ask the Hub to resend it, or use **Forgot password?** on the sign-in page.

## Inviting a partner (for Hub staff)

You need the **Manage partner organisations** permission (Programme Officers and the Hub Director have it).

1. Go to Workspace → **Partners** and open the organisation.
2. Under **Partner portal accounts**, enter the person's name and e-mail, then click **Invite**.
3. They receive an **Account invitation** e-mail: what partner access allows, where to sign in, and a button to choose their own password (works once, valid 72 hours). At their first sign-in they land on **Organisation & access**. The list shows when each person last signed in; use **Resend** if the invitation expired.
4. Use **Resend invitation** if the e-mail expired, or **Deactivate** to remove access straight away. Deactivating signs them out everywhere.

Every invitation, deactivation and reactivation is recorded in the audit log.

## Common problems

| Problem | Cause | Fix |
| --- | --- | --- |
| "This area is for partner organisations" | The account is staff or member, or is no longer linked to an organisation | Staff use the workspace and members use My account. If you are a partner, ask the Hub to check your organisation link. |
| A project is missing | Your organisation is not linked to it yet | Ask the Hub to add your organisation to the project. You are notified when they do. |
| "Choose a new password" banner | Your password was set by someone else or found in a leak | Choose a new password on **Organisation & access**. |

## How it works

- Role `partner` (`app/Enums/Role.php`) has no workspace permissions. `users.organization_id` links the account to one organisation.
- Routes under `/partner` use the `partner` middleware (`app/Http/Middleware/EnsurePartner.php`). Partners who open `/portal` are sent to `/partner`.
- `App\Services\PartnerPortal` scopes every query to the organisation. Another organisation's project returns 404, so its existence is not revealed.
- `App\Services\PartnerNotifier` sends the notifications. `ProjectService` calls it after saving a project.
- Tests: `tests/Feature/Partner/PartnerPortalTest.php`.
