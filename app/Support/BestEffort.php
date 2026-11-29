<?php

declare(strict_types=1);

namespace App\Support;

use App\Exceptions\SideEffectFailed;
use Throwable;

/**
 * Runs a secondary side effect (an e-mail, an in-app notice) after the main
 * action has already succeeded.
 *
 * Business rule: a member's submitted application, a reviewer's decision or a
 * staff message must not be lost because a mail server is down. So the
 * failure does not travel up to the user. It is not ignored either (AmaliTech
 * standard §6.1): it is wrapped with context (§6.3) and reported, which writes
 * it to the log and groups it on Workspace > System health, where the Hub sees
 * it and can retry the failed job.
 *
 * Use only for side effects. The main action must throw normally.
 */
final class BestEffort
{
    /** @param array<string, scalar|null> $context */
    public static function run(string $what, callable $sideEffect, array $context = []): void
    {
        try {
            $sideEffect();
        } catch (Throwable $e) {
            report(new SideEffectFailed($what, $context, $e));
        }
    }
}
