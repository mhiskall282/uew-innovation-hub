# Owner setup guide: Cloudflare R2, Render and GitHub

> **Audience:** Repository owner, Hub Director, whoever holds the hosting accounts · **Last verified:** 2026-12-03 against branch `chore/td-cleanup-and-setup-guide`
> **Related:** [Open work](OPEN-WORK.md), [Technical debt register](12-maintenance/technical-debt-register.md) (TD-014, TD-016), [Environment configuration](09-deployment-and-operations/environment-configuration.md), [Backup and restore](07-database/backup-and-restore.md), [Branching strategy](05-developer-guide/branching-strategy.md)

These are the settings that live in other people's dashboards, so no commit can change them. Do the sections in order. Each step says what to click, what to paste, and how to check it worked. Allow about an hour in total.

You need:

- Owner access to the GitHub repository `mhiskall282/uew-innovation-hub`.
- Access to the Render workspace that runs `uew-innovation-hub` and the database `uew-innovation-hub-db`.
- A Cloudflare account (free). R2 needs a payment card on file, but the free tier (10 GB stored, 1 million writes and 10 million reads a month) covers the Hub.
- The file `.env.render` on the developer's machine. It holds the generated values. It is git-ignored: copy it by hand or through a password manager, never by e-mail or chat.

> **Warning:** Never change `APP_KEY` on a live site. It encrypts sessions, signed links and the SMTP password stored in the database. A new key logs everyone out and makes the stored SMTP password unreadable.

## 1. Order of work

| Step | Section | Fixes |
| --- | --- | --- |
| 1 | [2. Cloudflare R2](#2-cloudflare-r2-file-storage) | Uploaded PDFs and gallery photos are lost on every deploy (TD-016). |
| 2 | [3. Render](#3-render) | Production settings, the database password, deploying only after CI passes (TD-014), the database expiry (TD-016). |
| 3 | [4. GitHub](#4-github) | Changes reach `main` only through a reviewed pull request with green CI (TD-014). |
| 4 | [5. Check everything](#5-check-everything) | Confirms the site reports no warnings. |

## 2. Cloudflare R2 (file storage)

Render's free web service has no permanent disk. Anything written to it disappears on the next deploy. A longer walk-through with costs, a local test and troubleshooting is in [CLOUDFLARE-R2-SETUP.md](CLOUDFLARE-R2-SETUP.md). R2 is an S3-compatible bucket. The Hub stores report PDFs and gallery photos there, and the app streams them to users after checking permissions, so the bucket stays private.

### 2.1 Create the bucket

1. Sign in at https://dash.cloudflare.com and open **R2 Object Storage** in the left menu. Accept the R2 terms if asked.
2. Click **Create bucket**.
3. Name: `uew-innovation-hub` (lowercase, no spaces). Location: **Automatic**. Default storage class: **Standard**.
4. Click **Create bucket**.
5. In the bucket's **Settings** tab, leave **Public access** disabled and do not add a custom domain. The app serves every file itself.

### 2.2 Create an API token for the bucket

1. Go back to **R2 Object Storage** and click **Manage API tokens** (also shown as **API** → **Manage API tokens**).
2. Click **Create API token** (choose an *Account API token* if offered both).
3. Token name: `uew-innovation-hub-render`.
4. Permissions: **Object Read & Write**.
5. Specify bucket: **Apply to specific buckets only** → `uew-innovation-hub`.
6. TTL: **Forever** (or a date, if you plan to rotate it; put the date in your calendar).
7. Click **Create API token**.
8. Copy these three values now. Cloudflare shows the secret only once.

| Cloudflare shows | Render variable |
| --- | --- |
| Access Key ID | `AWS_ACCESS_KEY_ID` |
| Secret Access Key | `AWS_SECRET_ACCESS_KEY` |
| Jurisdiction-specific endpoint for S3 clients, `https://<account-id>.r2.cloudflarestorage.com` | `AWS_ENDPOINT` |

Do not copy the endpoint with the bucket name on the end. The bucket goes in `AWS_BUCKET`.

### 2.3 Values to set in Render

Set these in section [3.1](#31-paste-the-environment-variables):

```text
DOCUMENTS_DISK=s3
GALLERY_DISK=s3
AWS_ACCESS_KEY_ID=<Access Key ID>
AWS_SECRET_ACCESS_KEY=<Secret Access Key>
AWS_DEFAULT_REGION=auto
AWS_BUCKET=uew-innovation-hub
AWS_ENDPOINT=https://<account-id>.r2.cloudflarestorage.com
AWS_USE_PATH_STYLE_ENDPOINT=true
```

Leave `AWS_URL` empty. It is only for public buckets.

> **Note:** Files uploaded before the switch were on the container disk and are already gone or will go on the next deploy. Ask the people who uploaded them to upload again. Records in the database (projects, applications, reports) are not affected.

## 3. Render

Open https://dashboard.render.com, then the web service **uew-innovation-hub**.

### 3.1 Paste the environment variables

1. Open **Environment** in the service's left menu.
2. Click **Edit**, then **Add from .env** (or add the variables one at a time).
3. Paste the contents of `.env.render`, then the R2 block from [2.3](#23-values-to-set-in-render).
4. Check these values before saving:

| Variable | Must be | Why |
| --- | --- | --- |
| `APP_ENV` | `production` | Turns on production behaviour. |
| `APP_DEBUG` | `false` | `true` shows stack traces, file paths and settings to visitors. |
| `APP_URL` | `https://uew-innovation-hub.onrender.com` (or the custom domain) | Links in e-mails and signed download links. |
| `APP_KEY` | Unchanged | See the warning at the top. Never paste a new one over the existing value. |
| `DB_CONNECTION` | `pgsql` | Without it the site falls back to SQLite on the wiped disk. |
| `DB_URL` | The **Internal Database URL** from the database's **Info** page | Internal traffic stays inside Render. |
| `BLOCK_DEFAULT_PASSWORDS` | `true` | Refuses the seed and leaked passwords. |
| `SESSION_SECURE_COOKIE` | `true` | Cookies only over HTTPS. |
| `MAIL_MAILER` | `smtp` with the `MAIL_*` values from `.env.render` | `log` sends no mail at all. |

5. Click **Save, rebuild, and deploy**.

### 3.2 Remove variables that should not be there

In the same **Environment** page, delete these if they exist:

| Variable | Why remove it |
| --- | --- |
| `DB_DATABASE` | Only used for SQLite. On PostgreSQL `DB_URL` holds the database name, and a stray value causes confusion. |
| `MAIL_ALWAYS_TO` | Sends every e-mail to one address. It is a testing switch; real users would get nothing. |

### 3.3 Rotate the database password

The database password was shared in a chat, so treat it as known.

Render rotates credentials by adding a new database user and then deleting the old one, with no downtime ([Render guide](https://render.com/docs/postgresql-credentials)).

1. Open the database **uew-innovation-hub-db** → **Info** and scroll to **Credential Rotation**.
2. Click **+ New default credential**, leave the username empty (Render generates one) and click **Create Credential**. The new user becomes the default.
3. Copy the new **Internal Database URL** from the top of the **Info** page.
4. Paste it into `DB_URL` on the web service (3.1) and save. The service redeploys. If `DB_URL` was linked from `render.yaml` (`fromDatabase`), Render fills it in on the next Blueprint sync instead; check the value changed.
5. Take the manual backup in [3.5](#35-database-plan-and-backups) first. Then, when the deploy is live and the site loads, go back to **Credential Rotation** and delete the old user `uew_hub`.
6. Update `.env.render` on the developer's machine so it does not hold the old password.

### 3.4 Deploy only after CI passes

`render.yaml` now sets `autoDeployTrigger: checksPass`, but Render only reads that for services managed by the Blueprint. Set it in the dashboard too:

1. Web service → **Settings** → **Build & Deploy** → **Auto-Deploy**.
2. Choose **After CI Checks Pass**. Save.

From now on Render waits until every GitHub check on the `main` commit is green. A red build never deploys.

### 3.5 Database plan and backups

Render's free PostgreSQL expires 30 days after it was created, and it has no backups. Pick one:

| Option | Cost | What to do |
| --- | --- | --- |
| Upgrade in Render (recommended) | From about USD 6 a month (Basic-256mb) | Database → **Settings** → **Instance type** → choose a paid plan. Paid plans include point-in-time recovery. Nothing else changes. |
| Move to Neon (free tier) | Free | Create a Neon project, run `pg_dump` from Render and `pg_restore` into Neon, then set `DB_URL` to Neon's connection string with `?sslmode=require`. See [backup-and-restore](07-database/backup-and-restore.md). |

Whatever you choose, take a manual copy before day 30. From any machine with the PostgreSQL client tools:

```bash
pg_dump "<External Database URL>" --format=custom --no-owner --file=uew-hub-$(date +%F).dump
```

The **External Database URL** is on the database's **Info** page. Store the file somewhere private; it contains personal data.

### 3.6 Data retention

The site runs `php artisan hub:prune` every night at 02:30. Defaults:

| Variable | Default | Meaning |
| --- | --- | --- |
| `RETENTION_READ_NOTIFICATIONS_DAYS` | `180` | Read notifications older than this are deleted. Unread ones are kept. |
| `RETENTION_AUDIT_LOG_DAYS` | `0` | `0` keeps the audit log forever. |
| `RETENTION_DELETED_RECORDS_DAYS` | `0` | `0` keeps soft-deleted projects, programmes, posts, publications and grant applications forever, so Deleted items can always restore them. |

Once the Hub agrees periods (for example 730 days of audit log and 90 days in Deleted items), add the variables in 3.1. Set them only after a decision: anything past the period is removed for good.

## 4. GitHub

Open https://github.com/mhiskall282/uew-innovation-hub → **Settings**.

### 4.1 Protect the main branch

1. **Settings** → **Rules** → **Rulesets** → **New ruleset** → **New branch ruleset**. (Classic alternative: **Branches** → **Add branch protection rule**.)
2. Name: `main`. Enforcement status: **Active**.
3. Target branches: **Add target** → **Include default branch**.
4. Turn on:
   - **Restrict deletions**.
   - **Block force pushes**.
   - **Require a pull request before merging**, with **Required approvals** `1`, **Dismiss stale pull request approvals when new commits are pushed**, and **Require review from Code Owners** (the reviewers are listed in `.github/CODEOWNERS`).
   - **Require status checks to pass**, with **Require branches to be up to date before merging**. Click **Add checks** and add each CI job: `Code style`, `Static analysis`, `Test coverage`, `Front-end build`, `Tests (sqlite)`, `Tests (pgsql)`, `Browser tests (Chromium, Firefox, WebKit, mobile)`, `Dependency audit`, `Docker image builds`. A check only appears in the list after it has run once on a pull request.
5. Bypass list: leave it empty. If you are the only maintainer and need to approve your own pull requests, set **Required approvals** to `0` instead of adding a bypass.
6. Click **Create**.

How work flows afterwards is in [branching-strategy](05-developer-guide/branching-strategy.md).

### 4.2 Merge settings

**Settings** → **General** → **Pull Requests**:

- Allow **merge commits** and **squash merging**. Turn off rebase merging so history keeps a record of each pull request.
- Turn on **Automatically delete head branches**.

### 4.3 Security features

**Settings** → **Advanced Security** (called **Code security** on some accounts):

- **Dependency graph**: on.
- **Dependabot alerts** and **Dependabot security updates**: on. Version updates are already configured in `.github/dependabot.yml`.
- **Secret scanning** and **Push protection**: on. Push protection blocks a commit that contains a known token format.
- **Private vulnerability reporting**: on. `SECURITY.md` tells researchers to use it.

### 4.4 After the history rewrite

The tester password was removed from every commit (TD-015), so every commit hash from `87df882` onwards changed. For anyone with an old copy:

1. Do not push from an old clone. It would bring the removed commits back.
2. Delete the old folder and clone again: `git clone https://github.com/mhiskall282/uew-innovation-hub.git`.
3. Old commit pages and closed pull request views can stay in GitHub's cache. To purge them, contact GitHub Support (https://support.github.com → **Remove sensitive data**) and give them the repository name and the old hash `87df882`.

## 5. Check everything

1. Wait for the deploy to finish (web service → **Events** shows **Deploy live**).
2. Open https://uew-innovation-hub.onrender.com/up. It must show the green "Application up" page.
3. Sign in as the Hub Director and open **Workspace** → **System health**. Every check should be green, and the dashboard should show no warning about `DOCUMENTS_DISK`, `GALLERY_DISK`, `APP_DEBUG` or the database.
4. Upload a test PDF to a project and a photo to a gallery album. Trigger a manual deploy (**Manual Deploy** → **Deploy latest commit**). After it finishes, both files must still open.
5. Open a pull request with a small change. GitHub must show the required checks and block merging until they pass.
6. Tick the items off in [OPEN-WORK.md](OPEN-WORK.md) section 1 and tell the developers so they can close TD-014 and TD-016 in the [register](12-maintenance/technical-debt-register.md).

## Troubleshooting

| Symptom | Likely cause | Fix |
| --- | --- | --- |
| System health shows "Documents storage" red after switching to R2 | Wrong endpoint, or the token is not allowed on this bucket | `AWS_ENDPOINT` must not include the bucket name; recreate the token with **Object Read & Write** on `uew-innovation-hub`. |
| Uploads fail with "SignatureDoesNotMatch" | Secret pasted with a space or newline | Paste `AWS_SECRET_ACCESS_KEY` again. |
| Site shows 500 errors after a deploy | Missing or wrong `DB_URL` or `APP_KEY` | Check **Logs** in Render. Restore the previous `APP_KEY` if it was changed. |
| Render does not deploy after merging | A CI check failed, so "After CI Checks Pass" held the deploy | Open the commit's checks in GitHub, fix the failure on a branch, merge again. |
| A check is missing from "Add checks" | It has not run on a pull request yet | Open a pull request, wait for CI, then add the check. |
