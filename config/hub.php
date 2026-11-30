<?php

/*
|--------------------------------------------------------------------------
| UEW Innovation Hub domain configuration
|--------------------------------------------------------------------------
| Reference data and operational settings for the platform. Values that
| differ per environment are read from env(); everything else lives here so
| it can be changed without touching code.
*/

return [

    'name' => 'UEW Innovation Hub',

    /* Deployed git commit, shown on System health (Render sets RENDER_GIT_COMMIT). */
    'release' => env('APP_RELEASE', env('RENDER_GIT_COMMIT')),
    'institution' => 'University of Education, Winneba',
    'contact_email' => env('HUB_CONTACT_EMAIL', 'innovationhub@uew.edu.gh'),
    'address' => 'P.O. Box 25, Winneba, Central Region, Ghana',
    'currency' => 'GH₵',

    /*
    | Storage disk used for uploaded documents (project reports, publication
    | PDFs, grant proposals). "private" is local disk storage; set to "s3" to
    | use any S3-compatible bucket (AWS S3, Cloudflare R2, Backblaze B2).
    */
    'documents_disk' => env('DOCUMENTS_DISK', 'private'),

    'api_docs_url' => env('API_DOCS_URL', 'https://github.com/mhiskall282/uew-innovation-hub/tree/main/docs/06-api-reference'),

    /* Maximum upload size for PDF documents, in kilobytes. */
    'max_upload_kb' => (int) env('MAX_UPLOAD_KB', 20480),

    /* Seconds that public and dashboard metrics stay cached. */
    'metrics_ttl' => (int) env('METRICS_CACHE_TTL', 300),

    /*
    | Password for demo accounts created by the DemoContentSeeder. Only used
    | when demo data is seeded; never seed demo data in production.
    */
    'seed_password' => env('SEED_PASSWORD', 'password'),

    /*
    | Refuse sign-in with well-known default passwords ("password", "secret"...).
    | Set BLOCK_DEFAULT_PASSWORDS=true on any hosted site once SEED_PASSWORD is
    | set (the boot-time `hub:secure-demo-accounts` then moves demo accounts to
    | it). Opt-in so switching it on never locks testers out unannounced.
    */
    'block_default_passwords' => (bool) env('BLOCK_DEFAULT_PASSWORDS', false),

    /*
    | Extra SHA-256 hashes of passwords known to be exposed (comma-separated),
    | on top of App\Support\CompromisedPasswords. Accounts that sign in with one
    | must choose a new password. Never put the plain password anywhere.
    */
    /*
    | Data retention (days), applied daily by `php artisan hub:prune`.
    | 0 = keep forever. The audit log and deleted records default to forever:
    | they are evidence, so the Hub must choose to shorten them.
    */
    'retention' => [
        'read_notifications_days' => (int) env('RETENTION_READ_NOTIFICATIONS_DAYS', 180),
        'audit_log_days' => (int) env('RETENTION_AUDIT_LOG_DAYS', 0),
        'deleted_records_days' => (int) env('RETENTION_DELETED_RECORDS_DAYS', 0),
    ],

    'leaked_password_sha256' => array_values(array_filter(array_map('trim', explode(',', (string) env('LEAKED_PASSWORD_SHA256', ''))))),

    /*
    | Allow search engines to index the public site. Off by default so test and
    | staging sites are never indexed; set SEARCH_INDEXING=true for the launch.
    */
    'search_indexing' => (bool) env('SEARCH_INDEXING', false),

    /*
    | True on hosts whose container disk is wiped on deploy (Render and Vercel set
    | these variables themselves). Used by hub:doctor to warn about local disks.
    */
    'ephemeral_disk' => (bool) (env('EPHEMERAL_DISK') ?? (env('RENDER') || env('VERCEL'))),

    /* Disk for gallery photos: 'gallery' (container disk) or 's3'. */
    'gallery_disk' => env('GALLERY_DISK', 'gallery'),

    /* Allow `db:seed` to create demo data when APP_ENV=production (demo sites only). */
    'seed_demo_data' => (bool) env('SEED_DEMO_DATA', false),

    /* First super administrator, created by `php artisan hub:create-admin`. */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Hub Director'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /* Research focus areas used for projects and grant applications. */
    'focus_areas' => [
        'STEM',
        'Educational Tech',
        'Agriculture',
        'Inclusive Education',
        'Digital Humanities',
        'Community Outreach',
    ],

    'post_categories' => [
        'General',
        'Grants & Awards',
        'Research Highlights',
        'Technology & Society',
        'Opportunities',
        'Events',
    ],

    'publication_types' => [
        'Research Paper',
        'Policy Brief',
        'Newsletter',
        'Technical Report',
        'Annual Report',
    ],

    'organization_types' => [
        'Funding Partner',
        'Government Agency',
        'Academic Institution',
        'NGO',
        'Industry Partner',
        'Partner',
    ],

    'partner_roles' => [
        'Funding Partner',
        'Implementing Partner',
        'Research Partner',
        'Technical Advisor',
        'Government Partner',
        'Host Institution',
        'Partner',
    ],
];
