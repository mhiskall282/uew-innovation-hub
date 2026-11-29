<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * One id per request, shown on error pages ("Reference: 3f9c…"), sent as the
 * X-Request-Id response header, and attached to every log line and error
 * event, so a screenshot from a user leads straight to the right log entry.
 */
final class RequestId
{
    private static ?string $id = null;

    public static function current(): string
    {
        return self::$id ??= (string) Str::uuid();
    }

    /** Accepts a well-formed id from a trusted proxy, otherwise generates one. */
    public static function start(?string $incoming = null): string
    {
        self::$id = $incoming && preg_match('/^[A-Za-z0-9-]{8,64}$/', $incoming) ? $incoming : (string) Str::uuid();

        return self::$id;
    }

    /** Short form for people to read out or type (first 8 characters). */
    public static function short(): string
    {
        return substr(self::current(), 0, 8);
    }

    public static function reset(): void
    {
        self::$id = null;
    }
}
