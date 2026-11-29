# API authentication

> **Audience:** Developers, integrators, security reviewers · **Last verified:** 2026-12-03 against branch `chore/td-cleanup-and-setup-guide`
> **Related:** [API overview](api-overview.md), [Endpoints](endpoints.md), [Rate limiting](rate-limiting.md), [Error codes](error-codes.md), [Authentication architecture](../04-architecture/authentication-architecture.md), [Data protection](../08-security/data-protection.md)

The open data API (all of `/api/v1` and every `/api/v2` route outside `/api/v2/me`) is public and unauthenticated by design. Any client can call it, and the only control on volume is the per-IP [rate limit](rate-limiting.md). The four `/api/v2/me` routes are the exception: they return the caller's own data and need a personal access token. This page covers both parts, and lists which data the public API deliberately leaves out.

## Public endpoints

| Question | Answer |
| --- | --- |
| Do I need an `Authorization` header? | No. Public routes ignore it. |
| Are cookies or sessions needed? | No. The `api` route group does not start a session. |
| Is there a CSRF token? | No. The API is `GET` and `HEAD` only and changes no data. Other methods return `405`. |
| Which permissions apply? | None. Public routes in [`routes/api.php`](../../routes/api.php) and `routes/api/v1.php`, `routes/api/v2.php` use only the `api.version` and `throttle:api` middleware. |
| Do staff or members see more through the public routes? | No. The response is the same for everyone. |
| Is Laravel Sanctum used? | No. The Hub has its own small token system, described below. |
| Can v1 return `401` or `403`? | No current v1 route raises them. In v2 only the `/me` routes do. |

> **Warning:** the public API needs no secrets. Do not put a personal access token in a browser app or any code that other people can read.

## Personal access tokens (`/api/v2/me`)

Any signed-in account can create tokens that let an app or a spreadsheet read that account's own data. The code is in `app/Services/ApiTokenService.php`, `app/Http/Middleware/AuthenticateApiToken.php`, `app/Models/ApiToken.php` and `app/Enums/ApiAbility.php`.

### Creating and revoking a token

The **API tokens** panel (`resources/views/components/account/api-tokens.blade.php`) is on every account page:

| Account | Page |
| --- | --- |
| Member | `/portal/profile` |
| Partner | `/partner/account` |
| Staff | `/workspace/account` |

1. Enter a token name (up to 80 characters), tick at least one ability, and choose an expiry of 30, 90 or 365 days (default 90).
2. Select **Create token**. The plain token is shown once, at the top of the panel. Copy it then. The Hub stores only its hash and cannot show it again.
3. The panel lists each token with its abilities, expiry and when it was last used. **Revoke** deletes the token at once, and apps using it get `401`.

Limits: at most 10 unexpired tokens per account, and 10 create requests per minute (`throttle:10,1` on `POST /account/tokens`). An account can only revoke its own tokens; another account's token id returns `404`. Creating and revoking a token write `auth.api_token_created` and `auth.api_token_revoked` to the audit log.

### Token format and storage

- A token is `uewh_` followed by 48 random characters. The prefix lets secret scanners recognise a leaked token.
- Tokens live in the `api_tokens` table: `user_id`, `name`, `token_hash`, `abilities` (JSON), `last_used_at`, `last_used_ip`, `expires_at`. `token_hash` is the SHA-256 hash of the plain token (64 hex characters, unique). The plain token is never stored.
- `last_used_at` and `last_used_ip` are written at most once a minute per token.
- `model:prune` deletes tokens 30 days after they expire, so owners can still see what stopped working.

### Sending a token

```http
GET /api/v2/me HTTP/1.1
Host: uew-innovation-hub.onrender.com
Authorization: Bearer uewh_...
```

The `api.token:<ability>` middleware accepts the request only if all of these hold:

- the bearer value starts with `uewh_` and its SHA-256 hash matches a row in `api_tokens`;
- the token has not expired;
- the owner's account is active (`is_active`);
- the token's abilities include the one the route needs.

The token's owner becomes the request user for that request only. No session or cookie is created.

### Abilities

Each route needs one ability. An account can only grant abilities that match data it already sees in the browser (`ApiAbility::forRole`).

| Ability | Route | Member | Partner | Staff |
| --- | --- | --- | --- | --- |
| `profile:read` | `GET /api/v2/me` | yes | yes | yes |
| `notifications:read` | `GET /api/v2/me/notifications` | yes | yes | yes |
| `applications:read` | `GET /api/v2/me/applications` | yes | no | no |
| `projects:read` | `GET /api/v2/me/projects` | no | yes | no |

Asking for an ability the account may not grant fails validation on the form ("Choose at least one of the permissions offered for your account."). Fields and examples for each route are in [endpoints.md](endpoints.md#authenticated-endpoints-apiv2me).

### Errors

Errors use the v2 envelope ([error-codes.md](error-codes.md)).

| Case | Status | Body |
| --- | --- | --- |
| No `Authorization` header, a value without the `uewh_` prefix, an unknown, revoked or expired token, or a deactivated owner | `401` | `{ "error": { "status": 401, "code": "unauthenticated", "message": "Unauthenticated." } }` |
| Valid token without the route's ability | `403` | `{ "error": { "status": 403, "code": "forbidden", "message": "This action is unauthorized." } }` |
| `/me/applications` with a non-member token, or `/me/projects` with a token whose owner is not a partner linked to an organisation | `404` | `not_found` |
| Rate limit reached | `429` | `rate_limited`, with `Retry-After` |

### Rate limits and caching

- The `/me` routes use the `api-token` limiter: 120 requests per minute per token (keyed by a hash of the bearer value), and 20 per minute per IP for requests without a token. They also sit inside the v2 group, so the shared `api` limit of 60 requests per minute per IP applies too. See [rate-limiting.md](rate-limiting.md).
- Responses carry `Cache-Control: private, no-store`, so shared caches and CDNs must not store them. They still carry an `ETag`.
- CORS allows any origin and any request header, without credentials (`config/cors.php`). A browser can therefore send a token, but anyone who can read the page can then copy it. Call `/me` from a server or a private script.

Both versions send CORS headers that allow any origin (`Access-Control-Allow-Origin: *`, no credentials). Browser code on any site can read the API.

## Data that the public endpoints include

| Endpoint | Data published (v1 and v2 unless noted) |
| --- | --- |
| `/stats` | Counts and sums over public projects, plus the number of organisations and publications |
| `/projects` | Public projects: title, summary, focus area, status, dates, beneficiary numbers, grant amount, lead researcher, department, partner names and roles, report download URL |
| `/publications` | Title, type, authors, abstract, publish date, journal, DOI URL, download count, document URL, linked public project |
| `/news` | Published posts, with the author's display name |
| `/partners` | Organisation name, type, website, count of public projects |
| `/programmes` | Published and closed programmes, including funding amount, dates and the apply URL |
| `/community` | Members who turned on a public profile and have XP above 0: name, affiliation, XP, level, badge titles. v1 returns the top 25. v2 returns up to `limit` (default 25, maximum 100). |
| `/albums` (v2 only) | Published albums with a cover, event date, location, linked visible programme, photo URLs |
| `/reference` (v2 only) | Filter values: focus areas, statuses, types, categories |
| `/deletions` (v2 only) | For each record that left the public API: resource name, id, reason (`deleted` or `unpublished`) and time |

## Data that the public endpoints exclude

The exclusions come from query scopes in the controllers and the field lists in the resource classes (both versions). The `/api/v2/me` routes are not covered by this table.

| Excluded data | How it is excluded |
| --- | --- |
| Internal projects (`projects.is_public = false`) | `Project::public()` on lists. `show` returns `404` when `is_public` is false. `/stats` counts public projects only. |
| Project `created_by`, `legacy_id`, `is_public`, `report_file_path` | Not in either `ProjectResource`. Only a `report_url` link is given when a report exists. |
| Partner contact e-mail | Not in either `PartnerResource` (a test asserts it never appears). |
| Draft, scheduled and soft-deleted posts | `Post::published()` and an `isPublished()` check on `show`. |
| Post cover image path and author e-mail | Not in the resources. Only the author's `name` is loaded. |
| Draft and archived programmes | `Program::visible()` and an `isVisible()` check on `show`. |
| Programme application form, capacity and applicant counts | Not in either `ProgramResource` or `ProgrammeResource`. The capacity count is used only to compute `is_accepting_applications`. |
| Applications, legacy grant applications, contact messages, broadcasts, progress reports, audit log | No public route reads them. A member token reads only the member's own programme applications (`/me/applications`). |
| Member e-mail, phone, date of birth, gender, region, disability, education level, bio, interests | The community endpoint selects only `id`, `name`, `affiliation`, `xp` and badge fields. |
| Members who did not opt in, and staff accounts | `User::onLeaderboard()` (member role, active account, public profile on, XP above 0). |
| Unpublished albums and photos whose files are missing | `Album::published()`, `is_published` check on `show`, and `AlbumPhoto::isAvailable()`. |
| Publication PDF paths | Only `document_url` is returned, and only when the publication has a document. |

Points to know:

- A publication linked to an internal project is still listed, with `project: null`. The publication itself is public by design.
- The community list shows real display names and badge titles. A member controls this with the "public profile" setting. See [badges and leaderboard](../02-user-guide/feature-guides/badges-and-leaderboard.md).
- Document and photo URLs point at web routes (`/documents/...`, `/media/photos/...`) that stream files. They are not part of the JSON API. See [api-integrations.md](api-integrations.md).
- `GET /api/v2/deletions` (public) lists records that left the public API, with the resource name, id and reason (`deleted` or `unpublished`). It reveals that a record was removed, not its content. See [endpoints.md](endpoints.md#get-apiv2deletions-apiv2deletions).
- The `/api/v2/me` routes are the only ones that return non-public data, and only the token owner's own. A partner token's `/me/projects` includes internal projects linked to the partner's organisation.

## Abuse controls that exist

- Rate limit of 60 requests per minute per IP address (`API_RATE_LIMIT_PER_MINUTE`). Behind Render's proxy, `TRUSTED_PROXIES=*` makes Laravel use the real client IP.
- Query validation. Unknown parameters are ignored. Known parameters with bad values return `422`.
- `v2` whitelists `sort` and `include`, and caps `limit` at 100. `v1` caps `per_page` at 50.
- Short shared caching (60 seconds by default), so a CDN can absorb repeated traffic.
- Security headers on every API response.

## Tests

`tests/Feature/Api/AuthenticatedApiTest.php` covers token creation (stored only as a hash, audit entry written), ability checks (`403 forbidden`), missing, wrong, expired and deactivated tokens (`401 unauthenticated`), owner-only data for members and partners, role limits on abilities and lifetimes, revocation, and the token panel on all three account pages.

## Adding an authenticated endpoint

1. Add the route inside the `me` group in `routes/api/v2.php`, with `->middleware('api.token:<ability>')`.
2. Add a new `ApiAbility` case if no existing ability fits, and decide in `ApiAbility::forRole` which account types may grant it.
3. Return the response through `MeController::private()` (or the same headers) so it is never cached by a shared cache.
4. Keep the public contract of `v1` and `v2` unchanged. Add a test next to `AuthenticatedApiTest`.
