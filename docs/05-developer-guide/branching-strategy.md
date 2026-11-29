# Branching Strategy

> **Audience:** Developers · **Last verified:** 2026-12-03 against branch `chore/td-cleanup-and-setup-guide`
> **Related:** [git-workflow](git-workflow.md), [development-workflow](development-workflow.md), `../09-deployment-and-operations/ci-cd-pipeline.md`, `../12-maintenance/release-management.md`, [SETTINGS](../SETTINGS.md)

The project uses short-lived branches off `main`. Every change reaches `main` through a pull request that passes CI. `main` deploys to Render only after its CI checks pass.

## The model

```mermaid
flowchart LR
    A["main (deploys after CI)"] --> B["feature/gallery-captions"]
    B --> C["Push branch, CI runs"]
    C --> D["Pull request into main"]
    D --> A
    A --> E["hotfix/fix-login-redirect"]
    E --> C
```

| Branch | Name pattern | Lifetime | Merges into |
| --- | --- | --- | --- |
| Default | `main` | Permanent | Deploys after CI checks pass |
| Feature | `feature/<topic>` | Days | `main` through a pull request |
| Fix | `fix/<topic>` | Hours to days | `main` |
| Chore | `chore/<topic>` | Days | `main` |
| Docs only | `docs/<topic>` | Days | `main` |
| Release | `release/<version>` | Days | `main` |
| Hotfix | `hotfix/<topic>` | Hours | `main`, fast |

The first branch done this way is `chore/td-cleanup-and-setup-guide`.

## Step by step

1. Start from an up-to-date `main` and create the branch:

   ```powershell
   git switch main
   git pull
   git switch -c feature/<topic>
   ```

2. Commit your work, then push the branch. CI runs on every push to these branch patterns:

   ```powershell
   git push -u origin feature/<topic>
   ```

3. Open a pull request into `main`: `https://github.com/mhiskall282/uew-innovation-hub/compare/main...<branch>`.
4. Merge only when CI is green. Use a merge commit or squash. Rebase merging is off.
5. Delete the branch after merging.
6. Keep a branch under a week old. Rebase onto `main` (`git rebase main`) instead of merging `main` into it, unless the branch is shared.

## What protects main

- CI runs on pushes to `main`, `feature/**`, `fix/**`, `chore/**`, `docs/**`, `release/**` and `hotfix/**`, on every pull request, on a schedule and on manual dispatch. It cancels older runs of the same ref.
- `render.yaml` sets `autoDeployTrigger: checksPass`, so Render deploys a `main` commit only after its GitHub checks pass. A service created by hand ignores this value. The owner must also set Auto-Deploy to "After CI Checks Pass" in the Render dashboard: [SETTINGS section 3.4](../SETTINGS.md#34-deploy-only-after-ci-passes).
- Branch protection on `main` (require a pull request, 1 approval, CODEOWNERS review, required checks, no force pushes) is an owner action: [SETTINGS section 4.1](../SETTINGS.md#41-protect-the-main-branch). It is tracked as TD-014 in the technical debt register and stays open until the owner sets it.
- Never force-push `main`. The one exception was the approved TD-015 history rewrite that removed a leaked tester password. Everyone must re-clone afterwards: [SETTINGS section 4.4](../SETTINGS.md#44-after-the-history-rewrite).

## Why a database change deserves its own care

A deploy of `main` runs `php artisan migrate --force` on the next Render boot (`docker/entrypoint.sh`, unless `RUN_MIGRATIONS=false`). A bad migration therefore runs against production data without a human in the loop. CI helps: on PostgreSQL it runs `migrate`, `migrate:rollback --step=1`, `migrate` and `db:seed`. See [database-development](database-development.md).

## Hotfixes

1. Branch `hotfix/<topic>` from `main`.
2. Reproduce the bug in a test, fix it, and run `php artisan test` and `vendor/bin/pint --test`.
3. Push the branch and open a pull request.
4. Merge after CI passes. Watch the Render deploy. The health check is `/up`.
5. If the deploy fails, revert the commit with `git revert <sha>` on a new branch.

## Release and versioning

The repository does not use version numbers or tags. `composer.json` still has the default `laravel/laravel` name and no `version`. Release practice is in `../12-maintenance/release-management.md` and `../12-maintenance/versioning-strategy.md`.
