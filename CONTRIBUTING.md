# Contributing to the UEW Innovation Hub platform

Thank you for helping. This guide explains how to set up the project, how changes are made and reviewed, and where help is needed most. It is short on purpose. The detail lives in the [developer guide](docs/05-developer-guide/developer-onboarding.md).

## Ways to contribute

| You want to... | Do this |
| --- | --- |
| Report a bug | Open a [bug report](https://github.com/mhiskall282/uew-innovation-hub/issues/new/choose). Never include passwords, codes or personal data. |
| Report a security problem | Follow [SECURITY.md](SECURITY.md). **Do not open a public issue.** |
| Suggest a feature | Open a feature request. Check [docs/OPEN-WORK.md](docs/OPEN-WORK.md) first. |
| Fix something | Pick an item from [docs/OPEN-WORK.md](docs/OPEN-WORK.md) or the [technical debt register](docs/12-maintenance/technical-debt-register.md), say in the issue that you are taking it, then open a pull request. |
| Improve the docs | Edit the page under `docs/` and run the docs checks below. |

## Set up in 10 minutes

You need PHP 8.2+ (8.4 recommended) with `pdo_sqlite` and `gd`, Composer 2, and Node.js 20.19+ or 22.12+.

```bash
git clone https://github.com/mhiskall282/uew-innovation-hub.git
cd uew-innovation-hub
composer install
npm ci
cp .env.example .env              # PowerShell: Copy-Item .env.example .env
php artisan key:generate
touch database/database.sqlite    # PowerShell: New-Item database/database.sqlite
php artisan migrate --seed
npm run build
php artisan serve
```

The full guide, with Windows notes and fixes for common problems, is [installation-guide.md](docs/05-developer-guide/installation-guide.md).

## How a change gets in

1. **Branch** from `main`: `feature/short-name`, `fix/short-name`, `chore/short-name` or `docs/short-name`. Do not commit to `main` directly. The full model is in the [branching strategy](docs/05-developer-guide/branching-strategy.md).
2. **Write the change and its tests together.** A bug fix starts with a test that fails without the fix.
3. **Run the checks locally.** These are the same ones CI runs:

   ```bash
   php vendor/bin/pint --test                 # code style (php vendor/bin/pint to fix)
   php vendor/bin/phpstan analyse             # static analysis, no new errors
   php artisan test --parallel                # PHPUnit
   npm run build                              # front-end build
   npm run test:e2e:chromium                  # browser tests, if you changed the UI
   php scripts/validate-docs.php              # if you changed docs
   ```

4. **Open a pull request** and fill in the template. CI must be green, and one review is required ([CODEOWNERS](.github/CODEOWNERS)).
5. **Merge** with squash. Render deploys `main` to the test site after its CI checks pass (`autoDeployTrigger: checksPass` in `render.yaml`). Hosting and GitHub settings that a commit cannot change are in the [Owner setup guide: Cloudflare R2, Render and GitHub](docs/SETTINGS.md).

Commit messages use the [Conventional Commits](https://www.conventionalcommits.org/) style: `feat: ...`, `fix: ...`, `docs: ...`, `refactor: ...`, `test: ...`, `chore: ...`.

## Rules that keep the platform safe

These are not optional. Reviewers will ask for changes if they are missed.

- **Access control lives in one place.** Roles and permissions are in `app/Enums/Role.php` and `app/Enums/Permission.php`. Routes use `can:` middleware, and records use policies in `app/Policies/`. Add tests for the roles that should *and should not* have access. `tests/Feature/Workspace/PrivilegesTest.php` checks every workspace route.
- **Thin controllers.** Validation goes in FormRequests (`app/Http/Requests/`), business rules in services (`app/Services/`), and changes go in transactions with an `AuditLogger::record()` entry.
- **Privileged fields are never mass assignable.** Examples are `role`, `is_active`, `status`, `published_at` and `must_change_password`. Only services set them.
- **Migrations are additive and reversible.** Add columns with defaults and never drop data in the same release. Check with `php artisan migrate`, `migrate:rollback`, then `migrate`.
- **API contracts are promises.** `/api/v1` is frozen. `/api/v2` changes must be additive. Breaking changes need a new version and the deprecation process in [deprecation-policy.md](docs/12-maintenance/deprecation-policy.md).
- **No secrets or personal data in the repository.** That covers code, tests, fixtures, screenshots and docs. Test fixtures must not contain real attack payloads, because antivirus tools quarantine them. Use harmless marker strings.
- **Docs change with code.** Update the affected page under `docs/` and add a line to [DOCUMENTATION-CHANGELOG.md](docs/DOCUMENTATION-CHANGELOG.md).

## Code style

PHP follows Laravel Pint (`pint.json`) with `declare(strict_types=1)` and typed signatures. Blade views reuse the `x-ui.*` components in `resources/views/components/ui/`. Styling uses the UEW Tailwind tokens in `resources/css/app.css`. More detail is in [coding-standards.md](docs/05-developer-guide/coding-standards.md) and [naming-conventions.md](docs/05-developer-guide/naming-conventions.md).

## Where help is needed

[docs/OPEN-WORK.md](docs/OPEN-WORK.md) lists what is left, grouped by who can do it: owner decisions, development work, and good first issues.

## Code of conduct

Be respectful and constructive. Review the code, not the person. Harassment of any kind is not tolerated. Report concerns to innovationhub@uew.edu.gh.
