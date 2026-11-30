# Exports (CSV, Excel, PDF) and changing your e-mail address

> **Audience:** Hub Director, Programme Officers, Reviewers, members and partners · **Last verified:** 2026-12-03 against branch `feature/exports-email-change-dashboard`
> **Related:** [Dashboard guide](../dashboard-guide.md), [Profile and account management](../profile-and-account-management.md), [User roles and permissions](../user-roles-and-permissions.md)

## 1. Export the project portfolio

Who can: anyone with **Export portfolio data** (`reports.export`): the Hub Director, Programme Officers and Reviewers.

1. Open **Workspace** → **Dashboard** and click **Export portfolio**, or open **Projects**, set any filters (search, status, focus area, year, partner) and click **Export**.
2. Choose a format:

| Format | What you get | Best for |
| --- | --- | --- |
| **CSV** | One row per project and a totals row, UTF-8 so Excel reads accents correctly | Importing into another system |
| **Excel (.xlsx)** | The same rows in a workbook with a coloured heading row; amounts and counts are real numbers | Sorting, filtering and charts in Excel or Google Sheets |
| **PDF** | A branded A4 landscape document: summary figures, status bars, then the project table | Printing or sending to partners |

The export uses the filters you set on the Projects page. The PDF lists the 500 most recent matching projects (the summary always covers all of them); use CSV or Excel for longer lists.

URL: `GET /workspace/projects/export?format=csv|xlsx|pdf` plus the list filters. CSV is the default.

## 2. Export the Hub report

Who can: anyone with **View reports** (`reports.view`).

1. Open **Workspace** → **Reports** and choose a period (presets or a custom range).
2. Click **Export report**, tick the sections you want (programmes, membership, inclusion, incubation budgets, most active members).
3. Click **Download PDF**, **Download Excel (.xlsx)** or **Download CSV**.

| Format | Layout |
| --- | --- |
| PDF | The branded report with the UEW crest, period, who exported it and when |
| Excel | A **Summary** sheet, then one sheet per table (for example Programmes, Gender, Age, Region, Incubation budgets) |
| CSV | The same tables one after another, each under its title, separated by a blank line |

Demographics appear only as totals in every format. URL: `GET /workspace/reports/export?format=pdf|xlsx|csv&range=...&sections[]=...`. The older `/workspace/reports/pdf` address still works.

## 3. Safety rules for every export

- Every export is recorded in the audit log (`report.projects_exported` or `report.exported`) with the format, filters or period, and who ran it.
- Text a user typed can never run as a spreadsheet formula: CSV cells starting with `=`, `+`, `-` or `@` get a leading apostrophe, and Excel cells are always written as text.
- Report exports are limited to 10 a minute per person.

## 4. Change your e-mail address

Every account can do this: members (**Portal** → **Profile & settings**), staff (**Workspace** → **Account settings**) and partners (**Partner portal** → **Account**).

1. In the **E-mail address** card, type the new address and your current password, then click **Send code**.
2. A 6-digit code arrives at the **new** address. It expires after the usual verification period. You keep signing in with the old address until you confirm.
3. Enter the code and click **Confirm and verify new address**. The new address is now your sign-in address and is marked **Verified**.
4. The old address gets a notice that the address changed, so a stolen session cannot move an account silently.

While a change is waiting you can **send a new code** (one a minute at most) or **Cancel the change**. The new address must not belong to another account. The audit log records `auth.email_change_requested` and `auth.email_changed`.

The Hub Director can no longer be asked to change a staff e-mail by hand; staff change it themselves the same way.
