<?php

declare(strict_types=1);

namespace App\Support;

use App\Console\Commands\SecureDemoAccounts;
use Illuminate\Support\Str;

/**
 * Passwords that must never protect an account: well-known defaults, and
 * passwords that were exposed (for example committed to the repository
 * history). Exposed passwords are stored only as SHA-256 hashes, so this file
 * never republishes them.
 *
 * Add a leaked password: append hash('sha256', $password) to LEAKED_SHA256
 * (compute it locally; never paste the plain password into code, issues or chat).
 */
final class CompromisedPasswords
{
    /** @var list<string> */
    private const LEAKED_SHA256 = [
        // Tester password committed in 87df882 (see docs/12-maintenance/technical-debt-register.md, TD-015).
        '2988e8a5ed3c559dcb6d6d7dd7a54c980e8d7ef5767661d1b1112f24259751ab',
    ];

    /** Exposed in public: an account using it is forced to choose a new password. */
    public static function isLeaked(string $password): bool
    {
        $known = [...self::LEAKED_SHA256, ...(array) config('hub.leaked_password_sha256', [])];

        return in_array(hash('sha256', $password), array_map('strtolower', $known), true);
    }

    /** Leaked or a well-known default; never accepted as a new password. */
    public static function isCompromised(string $password): bool
    {
        return self::isLeaked($password) || in_array(Str::lower($password), SecureDemoAccounts::WEAK, true);
    }
}
