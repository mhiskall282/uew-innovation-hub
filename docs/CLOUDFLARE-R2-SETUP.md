# Fix "DOCUMENTS_DISK" and "GALLERY_DISK": store uploads in Cloudflare R2 (free)

> **Audience:** Repository owner, Hub Director, whoever holds the hosting accounts · **Last verified:** 2026-12-03 against branch `feature/exports-email-change-dashboard`
> **Related:** [Owner setup guide](SETTINGS.md) (section 2), [Environment configuration](09-deployment-and-operations/environment-configuration.md), [Technical debt register](12-maintenance/technical-debt-register.md) (TD-016)

The Workspace dashboard shows this warning to the Hub Director:

> **Site configuration needs attention**
> DOCUMENTS_DISK: Uploaded documents are stored on the container disk, which this host wipes on every deploy.
> GALLERY_DISK: Gallery photos are stored on the container disk, which this host wipes on every deploy.

Render's free web service has no permanent disk. Every deploy starts from a clean container, so report PDFs, application uploads and gallery photos saved since the last deploy disappear. The fix is to store them in a bucket. This guide uses **Cloudflare R2**, which is free at the Hub's size and works with the Hub's existing S3 support. No code changes are needed, only settings.

Time needed: about 20 minutes.

## What it costs

R2's free tier resets every month ([Cloudflare R2 pricing](https://developers.cloudflare.com/r2/pricing/)):

| Free each month | Amount | What it means for the Hub |
| --- | --- | --- |
| Storage (Standard class) | 10 GB | Roughly 5,000 report PDFs of 2 MB, or 20,000 photos of 500 KB |
| Writes ("Class A" operations) | 1 million | Each upload is one write |
| Reads ("Class B" operations) | 10 million | Each download or photo view is one read |
| Data sent to visitors (egress) | Unlimited, always free | Downloads never cost anything |

You pay only above those amounts (USD 0.015 per extra GB a month). Cloudflare asks for a payment card or PayPal to turn R2 on, but charges nothing within the free tier.

> **Warning:** The free tier covers the **Standard** storage class only. Do not choose "Infrequent Access" for this bucket; it has no free tier and charges for every read.

To make sure you are never surprised, set a billing alert in step 1.4.

## 1. Create the Cloudflare account and the bucket

### 1.1 Sign up

1. Go to https://dash.cloudflare.com/sign-up and create an account with a Hub e-mail address (for example `innovationhub@uew.edu.gh`), so access does not depend on one person.
2. Confirm the e-mail Cloudflare sends.
3. Turn on two-factor authentication: profile icon (top right) → **My Profile** → **Authentication** → **Two-Factor Authentication**.

You do not need to add a website or domain to Cloudflare. R2 works without one.

### 1.2 Turn on R2

1. In the left menu choose **Storage & databases** → **R2 Object Storage** (on older dashboards: **R2**).
2. Click **Purchase R2 Plan** or **Add R2 subscription to my account**, add a card or PayPal, and confirm. The plan is the pay-as-you-go plan with the free tier above. You are not charged to sign up.

### 1.3 Create the bucket

1. On the R2 overview page click **Create bucket**.
2. Fill in:

| Field | Value |
| --- | --- |
| Bucket name | `uew-innovation-hub` (lowercase letters, numbers and hyphens only) |
| Location | **Automatic**. Cloudflare places the bucket near the first requests, which come from the Render service. |
| Default storage class | **Standard** |

3. Click **Create bucket**.
4. Open the bucket's **Settings** tab and check that **Public Development URL** is **Disabled** and there is no **Custom Domain**. The bucket must stay private: the Hub streams every file itself after checking who is asking.

### 1.4 Set a billing alert (optional, recommended)

1. Profile icon → **Billing** → **Billable usage** (or **Notifications** → **Add** → **Usage based billing**).
2. Create a notification for **R2 storage** at, for example, 8 GB, sent to the Hub e-mail address.

## 2. Create an access key for the Hub

1. Go back to **R2 Object Storage** and click **Manage API tokens** (on the right of the overview page, or under **Account details** → **API Tokens**).
2. Click **Create Account API token**. (A *User API token* also works, but stops working if that person leaves the account.)
3. Fill in:

| Field | Value |
| --- | --- |
| Token name | `uew-innovation-hub-render` |
| Permissions | **Object Read & Write** (not Admin) |
| Specify bucket(s) | **Apply to specific buckets only** → `uew-innovation-hub` |
| TTL | **Forever**, or a date if you plan to rotate it (put the date in a calendar) |
| Client IP address filtering | Leave empty. Render's outgoing addresses change. |

4. Click **Create API Token**.
5. The next page shows the values once. Copy them into a password manager now:

| Cloudflare label | Example shape | Goes into |
| --- | --- | --- |
| **Access Key ID** | 32 characters, letters and numbers | `AWS_ACCESS_KEY_ID` |
| **Secret Access Key** | 64 characters | `AWS_SECRET_ACCESS_KEY` |
| **Use jurisdiction-specific endpoints for S3 clients** (default) | `https://0123456789abcdef0123456789abcdef.r2.cloudflarestorage.com` | `AWS_ENDPOINT` |

The endpoint contains your **Account ID**, which is also shown on the R2 overview page. Copy it **without** `/uew-innovation-hub` on the end.

> **Warning:** Never paste these values into an issue, a chat, an e-mail or a commit. If one leaks, delete the token in **Manage API tokens** and create a new one.

## 3. Add the settings to Render

1. Open https://dashboard.render.com → the web service **uew-innovation-hub** → **Environment**.
2. Click **Edit** and set the following. Some already exist from `render.yaml`; change their values.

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

3. Leave `AWS_URL` empty or delete it. It is only for public buckets.
4. Click **Save, rebuild, and deploy**. The deploy takes a few minutes.

| Variable | Why this value |
| --- | --- |
| `DOCUMENTS_DISK=s3` | Report PDFs, publication files and application uploads go to the bucket. |
| `GALLERY_DISK=s3` | Event photos go to the bucket. |
| `AWS_DEFAULT_REGION=auto` | R2 has no regions; the SDK needs a value and R2 expects `auto`. |
| `AWS_USE_PATH_STYLE_ENDPOINT=true` | Sends requests as `endpoint/bucket/file`, which R2 supports for every bucket name. |

## 4. Check it worked

1. Wait until the service's **Events** tab shows **Deploy live**.
2. Sign in as the Hub Director and open the **Workspace** dashboard. The "Site configuration needs attention" box no longer lists `DOCUMENTS_DISK` or `GALLERY_DISK`.
3. Open **Workspace** → **System health**. **Documents storage** and **Gallery storage** must be green and say "s3 disk is writable". This check writes a small test file to the bucket, reads it back and deletes it.
4. Upload a report PDF to a test project and a photo to a gallery album.
5. In Cloudflare, open the bucket → **Objects**. You see the new files in folders.
6. In Render, click **Manual Deploy** → **Deploy latest commit**. After it finishes, open the project and the album again: the PDF downloads and the photo shows. The files survived the deploy.

Operators can run the same configuration check from a shell with `php artisan hub:doctor`.

### Test the key from your own computer first (optional)

From the project folder, with the values in your shell only (they are not saved anywhere):

```powershell
$env:AWS_ACCESS_KEY_ID='<Access Key ID>'
$env:AWS_SECRET_ACCESS_KEY='<Secret Access Key>'
$env:AWS_DEFAULT_REGION='auto'
$env:AWS_BUCKET='uew-innovation-hub'
$env:AWS_ENDPOINT='https://<account-id>.r2.cloudflarestorage.com'
$env:AWS_USE_PATH_STYLE_ENDPOINT='true'
php artisan tinker --execute="Storage::disk('s3')->put('.health/test.txt', 'ok'); echo Storage::disk('s3')->get('.health/test.txt'); Storage::disk('s3')->delete('.health/test.txt');"
```

It prints `ok` when the key, bucket and endpoint are right. Close the terminal afterwards so the secret leaves memory.

## 5. Files uploaded before the switch

Files saved on the container disk before step 3 are already gone, or go on the next deploy. The database records (projects, applications, reports, albums) are not affected; only the attached files are missing. Ask the people who uploaded them to upload them again: the project's **Edit** page for report PDFs, the application for applicants' files, and the album for photos.

## Troubleshooting

| What you see | Likely cause | Fix |
| --- | --- | --- |
| System health: "Documents storage" red, message mentions `InvalidAccessKeyId` | Key ID typed wrong, or the token was deleted | Paste `AWS_ACCESS_KEY_ID` again, or create a new token (step 2). |
| `SignatureDoesNotMatch` | The secret has a space or line break, or belongs to another token | Paste `AWS_SECRET_ACCESS_KEY` again, carefully. |
| `NoSuchBucket` | `AWS_BUCKET` differs from the bucket name, or the endpoint includes the bucket | Use exactly `uew-innovation-hub`; remove `/uew-innovation-hub` from `AWS_ENDPOINT`. |
| `AccessDenied` | The token is limited to another bucket, or is read-only | Recreate the token with **Object Read & Write** on `uew-innovation-hub`. |
| Could not resolve host | Typo in the account ID part of `AWS_ENDPOINT` | Copy the endpoint again from the token page or the R2 overview. |
| The warning is still on the dashboard | The deploy has not finished, or the variable is spelled differently | Check **Events** for **Deploy live**; the values must be exactly `s3` (lowercase). |
| Photos show but old ones are broken | Uploaded before the switch | See section 5. |

## Rotating the key later

1. Create a second token (step 2) with the same settings.
2. Replace `AWS_ACCESS_KEY_ID` and `AWS_SECRET_ACCESS_KEY` in Render and deploy.
3. Check System health is green, then delete the old token in **Manage API tokens**.
