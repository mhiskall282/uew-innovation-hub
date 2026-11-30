<?php

declare(strict_types=1);

namespace App\Support;

use App\Console\Commands\SecureDemoAccounts;

/**
 * Configuration risks for the running environment, in priority order. Used by
 * `php artisan hub:doctor` (boot log, CI, operators) and shown to the Hub
 * Director on the workspace dashboard. Pure reads: never changes anything.
 *
 * Each finding: ['level' => critical|warning|info, 'key' => ..., 'message' => ..., 'fix' => ...]
 */
final class DeploymentChecks
{
    /** @return list<array{level: string, key: string, message: string, fix: string}> */
    public static function run(): array
    {
        $production = app()->isProduction();
        $ephemeralHost = (bool) config('hub.ephemeral_disk');
        $findings = [];
        $add = function (string $level, string $key, string $message, string $fix) use (&$findings) {
            $findings[] = compact('level', 'key', 'message', 'fix');
        };

        if ($ephemeralHost && config('database.default') === 'sqlite') {
            $add('critical', 'DB_CONNECTION', 'The database is SQLite on a disk this host wipes on every deploy: all accounts, applications and content are lost at each deploy.', 'Attach PostgreSQL: set DB_CONNECTION=pgsql and DB_URL (Render database or a free Neon database).');
        }
        if ($production && config('app.debug')) {
            $add('critical', 'APP_DEBUG', 'Debug mode is on in production: error pages show code and configuration.', 'Set APP_DEBUG=false.');
        }
        if ($production && ! str_starts_with((string) config('app.url'), 'https://')) {
            $add('critical', 'APP_URL', 'APP_URL is not HTTPS, so links in e-mails and signed links use an insecure address.', 'Set APP_URL to the https:// address of the site.');
        }
        if ($production && config('hub.seed_demo_data') && ! SecureDemoAccounts::isStrong((string) config('hub.seed_password'))) {
            $add('critical', 'SEED_PASSWORD', 'Demo accounts are enabled with a weak or default password.', 'Set a strong SEED_PASSWORD (12+ characters, mixed case, a number).');
        }
        if ($production && ! config('hub.block_default_passwords')) {
            $add('warning', 'BLOCK_DEFAULT_PASSWORDS', 'Sign-in with well-known default passwords is allowed.', 'Set BLOCK_DEFAULT_PASSWORDS=true once SEED_PASSWORD is set.');
        }
        if ($production && in_array(config('mail.default'), ['log', 'array'], true)) {
            $add('warning', 'MAIL_MAILER', 'E-mail is written to the log, not sent: members never receive codes or decisions.', 'Configure SMTP in Site settings > E-mail, or set MAIL_MAILER=smtp and the MAIL_* variables.');
        }
        if ($ephemeralHost && config('hub.documents_disk') !== 's3') {
            $add('warning', 'DOCUMENTS_DISK', 'Uploaded documents are stored on the container disk, which this host wipes on every deploy.', 'Set DOCUMENTS_DISK=s3 with an S3-compatible bucket (AWS_* variables). Step by step with free Cloudflare R2: docs/CLOUDFLARE-R2-SETUP.md.');
        }
        if ($ephemeralHost && config('hub.gallery_disk') !== 's3') {
            $add('warning', 'GALLERY_DISK', 'Gallery photos are stored on the container disk, which this host wipes on every deploy.', 'Set GALLERY_DISK=s3 with an S3-compatible bucket (AWS_* variables). Step by step with free Cloudflare R2: docs/CLOUDFLARE-R2-SETUP.md.');
        }
        if ($production && config('queue.default') === 'sync') {
            $add('warning', 'QUEUE_CONNECTION', 'The queue runs inside web requests, so a slow mail server slows every page that sends mail.', 'Set QUEUE_CONNECTION=database (or redis) and run a worker.');
        }
        if ($production && ! config('hub.search_indexing')) {
            $add('info', 'SEARCH_INDEXING', 'Search engines are asked not to index the site (right for test sites).', 'Set SEARCH_INDEXING=true at launch.');
        }

        return $findings;
    }

    /** @return list<array{level: string, key: string, message: string, fix: string}> */
    public static function problems(): array
    {
        return array_values(array_filter(self::run(), fn (array $f) => $f['level'] !== 'info'));
    }
}
