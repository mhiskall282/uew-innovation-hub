# Security Policy

The UEW Innovation Hub platform holds personal data about members and applicants. Please help us keep it safe.

## Reporting a vulnerability

**Do not open a public issue.** Report privately instead:

1. Use GitHub's private reporting: [Report a vulnerability](https://github.com/mhiskall282/uew-innovation-hub/security/advisories/new), or
2. E-mail **innovationhub@uew.edu.gh** with the subject "Security report".

Include what you found, the steps to reproduce it, and the impact you expect. Do not include real personal data. If you need to prove access, describe it rather than copying records.

We aim to:

| Step | Target |
| --- | --- |
| Acknowledge your report | 3 working days |
| Confirm or reject it, with a severity | 10 working days |
| Fix critical and high issues | 30 days |

We will credit you in the fix notes unless you ask us not to.

## Scope

In scope: this repository and the sites built from it, including the public website, member portal, staff workspace, open data API (`/api/v1`, `/api/v2`), e-mail links and file downloads.

Out of scope: denial-of-service and volume testing, social engineering of Hub staff, physical attacks, and issues in third-party services (Render, GitHub, mail providers) that are not caused by our configuration.

## Safe harbour

Good-faith research that follows this policy is welcome. Do not access, change or delete data that is not yours, do not degrade the service, and stop once you have shown the issue. Test against a local copy where you can: see [docs/05-developer-guide/installation-guide.md](docs/05-developer-guide/installation-guide.md).

## Supported versions

Only the `main` branch, which is what is deployed, receives security fixes.

## For maintainers

The controls, known gaps and the incident procedure are documented in [docs/08-security/](docs/08-security/security-overview.md). Start with [security-incident-response.md](docs/08-security/security-incident-response.md). Run `php artisan hub:doctor` on any environment to check for risky configuration.
