# UEW Innovation Hub

The project, funding and communications platform for the Innovation Hub at the University of Education, Winneba (UEW).

It has three parts:

| Part | URL | Who uses it |
| --- | --- | --- |
| Public website | `/` | Anyone: programmes, projects, publications, news, partners and the community leaderboard |
| Member portal | `/portal` | Members: apply, message the Hub, track decisions, submit progress and budget reports, earn badges |
| Partner portal | `/partner` | Partner organisations: their linked projects (including internal ones), progress, reports and account |
| Staff workspace | `/workspace` | Hub staff, by role: programmes, reviews, incubation board, members, broadcasts, content, reports, administration |
| Open data API | `/api/v2` (current), `/api/v1` (frozen) | Partners and app developers: read-only JSON for public data, cursor paging, incremental sync and a deletions feed in v2. `/api/v2/me` returns the caller's own data with a personal access token. |

Everyone signs in at `/sign-in` (`/login` redirects there). Staff land in the workspace, members in their portal, partners in the partner portal.

Built with Laravel 12, PHP 8.4, Blade, Tailwind CSS v4 and Alpine.js. Runs on SQLite locally and PostgreSQL or MySQL in production.

## Features

**Public website**
- Impact figures, six focus areas, current projects, latest news and publications
- Project directory with search and filters; project pages with partners, reach and report download
- Publication library with PDF downloads (download counts recorded)
- News, blog posts and announcements written in Markdown
- Programmes (grants, fellowships, incubation, competitions, training, events) with open / upcoming / closed tabs
- Member accounts: sign-up, 6-digit e-mail verification, onboarding with interests, password reset by code
- Member portal: apply with custom forms (answers pre-filled from the profile), save drafts, upload PDFs, track status, withdraw
- Live notification bell for every application step, message and report decision. It polls for new notifications every 30 seconds and pauses while the tab is hidden.
- Messages between applicants and staff on each application
- Progress and budget reports for accepted teams, with spending lines and server-calculated totals
- Badges (winner, finalist, participant, alumni, mentor, custom), XP levels and an opt-in public community leaderboard
- Members can download a copy of their data and erase their own account

**Partner portal**
- Partner accounts created by staff for an organisation
- The organisation's linked projects, including internal ones, with progress and report downloads
- Account page for the organisation details, profile and password

**Open data API**
- Public `v1` and `v2` endpoints, with cursor paging, `updated_since` sync and a `/api/v2/deletions` feed in `v2`
- Authenticated `/api/v2/me` endpoints with personal access tokens (`uewh_...`, stored as SHA-256 hashes, per-role abilities, 30 to 365 day expiry), created in the API tokens panel of every account page

**Staff workspace**
- Dashboard with portfolio, reach, funding and grant pipeline figures, adjusted to the user's role
- Projects: create, edit, archive, link partners with roles, upload reports, mark as internal, CSV export, change history
- Programmes with a drag-free form builder, profile pre-fill, capacity and dates; launch announcements to matching members
- Application review queue, bulk decisions, scores, messages to applicants; reviewers never see gender or disability
- Incubation board: progress reports, review with feedback, spending vs funding per programme
- Members, badge awards, broadcasts, reports with anonymous inclusion figures and leaderboard
- Reports for any period (presets or a custom from/to range) with a branded PDF export; you choose the sections and each export is audited
- Legacy grant applications from the old system, still reviewable
- News and posts: drafts, publish now or schedule; interns draft, officers publish
- Publications and partner organisations management
- Staff accounts with five roles, deactivation, password resets and a last-Hub-Director safeguard
- Permission groups that give chosen staff extra permissions on top of their role
- Website content editor for the text of every public page
- Deleted items: restore soft-deleted projects, programmes, posts, publications and grant applications
- Audit log of every sign-in and change, with field-level diffs
- System health page: dependency checks, configuration risks, recorded server errors and failed jobs
- Daily data pruning (`php artisan hub:prune`, 02:30) of read notifications and, when the Hub sets a period, old audit entries and deleted records
- Branded error pages, responsive layout, collapsible sidebar

**Roles**

| Role | Can |
| --- | --- |
| Hub Director (`super_admin`) | Everything, including staff accounts, the audit log and archiving projects |
| Programme Officer (`officer`) | Projects, partners, publications, grant reviews, publish content, exports |
| Grant Reviewer (`reviewer`) | Review grant applications, view the portfolio, exports |
| Communications Intern (`intern`) | Draft news and blog posts, view the portfolio |
| Read-only Staff (`viewer`) | View the portfolio |

Members (`member`) and partners (`partner`) are the two account types outside the workspace. The matrix lives in [`app/Enums/Role.php`](app/Enums/Role.php) and is enforced on every route and action. Permission groups add permissions on top of a role. See [docs/security.md](docs/security.md).

## Run it locally

Requirements: PHP 8.2+ (8.4 recommended) with `pdo_sqlite`, Composer 2, Node.js 20.19+ or 22.12+.

```bash
git clone https://github.com/mhiskall282/uew-innovation-hub.git
cd uew-innovation-hub
composer install
npm ci
cp .env.example .env          # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate
touch database/database.sqlite  # PowerShell: New-Item database/database.sqlite
php artisan migrate --seed      # schema plus demo accounts and sample content
php artisan hub:import-documents  # copies the legacy report and newsletter PDFs into storage
npm run build
php artisan serve
```

Open http://localhost:8000 for the public site and sign in at http://localhost:8000/sign-in.

For live CSS/JS reloading run `npm run dev` in a second terminal. Queued emails are written to `storage/logs/laravel.log` (`MAIL_MAILER=log`); run `php artisan queue:work` to process them.

### Demo accounts

`php artisan db:seed` creates one account per role. The password for all of them is `password` (change it with `SEED_PASSWORD` before seeding).

| Email | Role |
| --- | --- |
| admin@uew.edu.gh | Hub Director |
| officer@uew.edu.gh | Programme Officer |
| reviewer@uew.edu.gh | Grant Reviewer |
| intern@uew.edu.gh | Communications Intern |
| viewer@uew.edu.gh | Read-only Staff |
| member@uew.edu.gh | Member with applications, an accepted programme, badges, messages and a progress report |
| newmember@uew.edu.gh | Member who has not finished onboarding |

Demo data is for local use only. The seeder refuses to run in production unless `SEED_DEMO_DATA=true`. Real deployments create their first administrator with `php artisan hub:create-admin` (see [docs/deployment.md](docs/deployment.md)).

## Tests

```bash
php artisan test
```

PHPUnit feature and unit tests, plus Playwright browser tests (`npm run test:e2e`: journeys on Chromium, Firefox, WebKit and mobile, axe accessibility checks, and layouts from 320 to 1920px), cover the public site, member sign-up with e-mail codes, onboarding, password reset, sign-in and lockout, the role-by-page access matrix, applications, notifications, messages, progress reports, badges and XP, the community page, profile pre-fill, content and user management, document access, the API and security headers. `RouteSmokeTest` requests every page as a guest and as every role and fails on any server error.

CI ([`.github/workflows/ci.yml`](.github/workflows/ci.yml)) runs Pint, PHPStan, the asset build, a Blade compile check, the tests on SQLite and PostgreSQL, a coverage gate that fails if line coverage drops below `tests/coverage-minimum.txt`, the browser tests, `composer audit`, `npm audit` and a Docker build on every push to `main` and to work branches, and on every pull request.

Changes reach `main` through a pull request from a short-lived branch (see the [branching strategy](docs/05-developer-guide/branching-strategy.md)). Render deploys `main` only after its CI checks pass (`autoDeployTrigger: checksPass` in `render.yaml`).

## Deploy

- **Render** (Docker, free tier): [`render.yaml`](render.yaml) blueprint, [`Dockerfile`](Dockerfile)
- **Vercel** (serverless PHP): [`vercel.json`](vercel.json), [`api/index.php`](api/index.php)

Step-by-step instructions, costs and limits are in [docs/deployment.md](docs/deployment.md). Settings that live in the hosting dashboards (Cloudflare R2 storage, Render environment, GitHub branch protection) are in the [Owner setup guide: Cloudflare R2, Render and GitHub](docs/SETTINGS.md).

## Documentation

The full documentation lives in the **[documentation portal](docs/README.md)**: user and administrator guides, architecture with diagrams, developer guide, API v1/v2 reference, database, security, deployment and operations, testing, troubleshooting, maintenance and product documentation, each with reading paths by role.

- [Owner setup guide: Cloudflare R2, Render and GitHub](docs/SETTINGS.md): dashboard settings no commit can change
- [Fix the storage warnings with free Cloudflare R2](docs/CLOUDFLARE-R2-SETUP.md): step by step for DOCUMENTS_DISK and GALLERY_DISK
- [Open work](docs/OPEN-WORK.md): what is left, grouped by who can do it
- [Branching strategy](docs/05-developer-guide/branching-strategy.md): how changes reach `main`

Earlier summaries, kept for reference:

- [Architecture](docs/architecture.md): structure, layers, data model, request flow, scaling
- [API v1 summary](docs/api.md): superseded by the [API reference](docs/06-api-reference/api-overview.md), which covers v1 and v2
- [Deployment](docs/deployment.md): local, Render, Vercel, storage, mail, upgrades
- [Security](docs/security.md): access control, data protection, hardening checklist
- [Member guide](docs/guides/member-guide.md): sign-up, applying, reports, badges, troubleshooting
- [Staff guide](docs/guides/staff-guide.md): roles, programmes, reviews, incubation board, administration, troubleshooting
- [Audit, test results and handover](docs/audit/FINAL_PROJECT_HANDOVER_REPORT.md)
- [Stakeholder overview](docs/guides/stakeholder-overview.md): what the platform does, value, data protection, costs

## Repository layout

```
app/
  Console/Commands/   hub:create-admin, hub:import-documents, hub:prune, hub:doctor, hub:secure-demo-accounts
  Enums/              Role, Permission, ProjectStatus, GrantStatus, PostType
  Http/Controllers/   Site/ (public), Workspace/ (staff), Api/V1/ and Api/V2/ (open data), Auth/
  Http/Requests/      Validation for every form
  Http/Resources/     API representations (public fields only)
  Models/             Eloquent models and shared concerns
  Policies/           Per-model authorization
  Services/           Business logic: projects, grants, posts, users, documents, metrics, audit
resources/views/
  site/ workspace/ auth/ errors/ emails/ components/ui/ components/layouts/
docker/               Apache, PHP and entrypoint for the container image
docs/                 Project documentation
legacy/               The original procedural PHP system, kept for reference only (not deployed)
reports/, publications/  Legacy PDFs imported by hub:import-documents
```
