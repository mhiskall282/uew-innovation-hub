# Git Workflow

> **Audience:** Developers · **Last verified:** 2026-12-03 against branch `chore/td-cleanup-and-setup-guide`
> **Related:** [branching-strategy](branching-strategy.md), [development-workflow](development-workflow.md), `../09-deployment-and-operations/ci-cd-pipeline.md`, `../09-deployment-and-operations/rollback-procedures.md`

How changes reach `main`, the commit message style in use, and what to do before you push. The branch model is in [branching-strategy](branching-strategy.md).

## How changes reach main

Early history is linear, with commits made straight to `main`. That is no longer the practice. The older commits look like this:

```text
9f3bdee Security: remove web-shell string from a test fixture (Defender alert); add repository security scan
50a83df Gallery: hide photos whose files were lost instead of showing broken images
c41cf32 Fix header overflow at 1024px after adding Gallery to the menu
30ec5f6 Gallery, least-privilege admin controls, UEW-branded e-mails with hosted images
f41748b Security: update Symfony components for CVE-...
a5bbeb9 Audit hardening, browser tests, accessibility and mobile fixes, Gmail SMTP verified
87df882 Secure demo accounts: rotate default passwords to SEED_PASSWORD on boot; ...
df331f4 CI: audit composer.lock directly; checkout v5
...
01e8701 init
```

Current practice:

- Work happens on short-lived branches off `main`: `feature/<topic>`, `fix/<topic>`, `chore/<topic>`, `docs/<topic>`, `release/<version>`, `hotfix/<topic>`.
- Pushing one of these branches triggers CI. CI also runs on every pull request, on pushes to `main`, on a schedule and on manual dispatch.
- Open a pull request into `main` and merge it only when CI is green. Use a merge commit or squash. Rebase merging is off.
- Render deploys a `main` commit only after its CI checks pass (`autoDeployTrigger: checksPass` in `render.yaml`).
- Branch protection on `main` is an owner action, tracked as TD-014. See [SETTINGS section 4.1](../SETTINGS.md#41-protect-the-main-branch).

Run the checks in [development-workflow](development-workflow.md) before you push.

## Commit messages

Actual style: one line, imperative or descriptive, often starting with an area word and a colon (`Security:`, `CI:`) or the feature name (`Gallery:`). Examples: `Fix header overflow at 1024px after adding Gallery to the menu`, `CI: audit composer.lock directly; checkout v5`.

`.ai/rules/git.md` asks for conventional prefixes: `feat:`, `fix:`, `refactor:`, `test:`, `docs:`, `style:`, `chore:`, `migration:`. The history does not follow that rule. For new commits, follow the written rule (it is easy to read and to scan), and keep it in this shape:

```text
<type>: <what changed and why, under about 72 characters>
```

Examples: `fix: hide gallery photos whose files are missing`, `migration: add programme deadline index`, `docs: add developer guide`.

Rules from `.ai/rules/git.md` that apply:

1. Keep commits small and about one thing.
2. Never commit secrets, `.env` files or credentials.
3. Run the tests and the style check before committing.
4. Do not commit temporary files, editor folders or OS files.

## Before you commit

```powershell
vendor\bin\pint --test      # style check (use vendor\bin\pint to fix)
php artisan test            # PHPUnit
git status                  # look for .env, *.sqlite, test-results/, playwright-report/
```

```bash
vendor/bin/pint --test
php artisan test
git status
```

`.gitignore` already excludes `.env`, `.env.*` (except `.env.example`), `vendor/`, `node_modules/`, `public/build`, `public/hot`, `database/database.sqlite`, `database/e2e.sqlite`, `test-results/`, `playwright-report/`, and `storage/*.ps1`.

> **Warning:** A tester password was committed in git history (commit `87df882`). Do not copy it and do not reuse it anywhere. If you find another secret in history, tell the project owner. Rewriting shared history needs the owner's agreement.

## Line endings on Windows

`.gitattributes` sets `* text=auto eol=lf`, and `.editorconfig` sets `end_of_line = lf`. Git on Windows may print "LF will be replaced by CRLF" warnings if `core.autocrlf` is true. They are harmless with these settings, but do not commit CRLF files.

## Undoing mistakes

| Situation | Safe action |
| --- | --- |
| Bad commit not yet pushed | `git commit --amend`, or `git reset --soft HEAD~1` to keep the changes |
| Bad commit already on `main` | `git revert <sha>` on a new branch and merge it through a pull request (history stays intact) |
| Production broken after a deploy | Merge a revert pull request (Render redeploys after CI passes), or redeploy a previous build from the Render dashboard. See `../09-deployment-and-operations/rollback-procedures.md` |

> **Warning:** Never force-push `main`. The one exception was the approved TD-015 history rewrite that removed a leaked tester password. Everyone must re-clone afterwards: [SETTINGS section 4.4](../SETTINGS.md#44-after-the-history-rewrite).

## Still open

- Turn on GitHub branch protection for `main` (owner action, TD-014): [SETTINGS section 4.1](../SETTINGS.md#41-protect-the-main-branch).
- Add a commit message check (for example commitlint) once the team agrees on the prefixes.
