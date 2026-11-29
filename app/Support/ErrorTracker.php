<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\ErrorEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Records server errors for the System health page, grouped by fingerprint.
 *
 * Fault tolerance rules: recording must never cause or hide an error. It runs
 * after Laravel's normal logging, swallows its own failures, skips itself when
 * the database is the thing that failed, and stores no request body, query
 * string or secrets (only the path, route name and a scrubbed message).
 */
final class ErrorTracker
{
    private static bool $recording = false;

    public static function record(Throwable $e): void
    {
        if (self::$recording || app()->runningUnitTests() && ! config('hub.track_errors_in_tests', false)) {
            return;
        }

        self::$recording = true;

        try {
            $request = app()->bound('request') ? request() : null;
            $file = self::relativePath($e->getFile());
            $fingerprint = sha1($e::class.'|'.$file.'|'.$e->getLine());
            $now = now();

            DB::transaction(function () use ($e, $request, $file, $fingerprint, $now) {
                $existing = ErrorEvent::query()->where('fingerprint', $fingerprint)->lockForUpdate()->first();
                $context = [
                    'message' => self::scrub($e->getMessage()),
                    'method' => $request?->method(),
                    'path' => $request ? Str::limit('/'.ltrim($request->path(), '/'), 490, '') : null,
                    'route' => $request?->route()?->getName(),
                    'user_id' => $request?->user()?->getKey(),
                    'request_id' => RequestId::current(),
                    'last_seen_at' => $now,
                ];

                if ($existing) {
                    // A resolved error that comes back is open again.
                    $existing->forceFill($context + ['occurrences' => $existing->occurrences + 1, 'resolved_at' => null])->save();

                    return;
                }

                (new ErrorEvent)->forceFill($context + [
                    'fingerprint' => $fingerprint,
                    'exception' => $e::class,
                    'file' => $file,
                    'line' => $e->getLine(),
                    'occurrences' => 1,
                    'first_seen_at' => $now,
                ])->save();
            });
        } catch (Throwable) {
            // The database may be the failing dependency; the log channel still has the error.
        } finally {
            self::$recording = false;
        }
    }

    /** Removes values that look like secrets, tokens, e-mail addresses or long numbers. */
    public static function scrub(string $message): string
    {
        $message = preg_replace([
            '/(password|passwd|secret|token|key|authorization)(["\']?\s*[:=]\s*)\S+/i',
            '/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/',
            '/\b(?:base64:)?[A-Za-z0-9+\/]{40,}={0,2}\b/',
            '/\b\d{9,}\b/',
        ], ['$1$2[redacted]', '[email]', '[redacted]', '[number]'], $message) ?? $message;

        return Str::limit($message, 2000);
    }

    private static function relativePath(string $file): string
    {
        $base = base_path().DIRECTORY_SEPARATOR;

        return str_replace('\\', '/', str_starts_with($file, $base) ? substr($file, strlen($base)) : $file);
    }
}
