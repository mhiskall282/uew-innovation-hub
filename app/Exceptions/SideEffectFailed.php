<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/** A secondary side effect (e-mail, notification) failed after its main action succeeded. See App\Support\BestEffort. */
final class SideEffectFailed extends RuntimeException
{
    /** @param array<string, scalar|null> $context */
    public function __construct(string $what, private readonly array $context, Throwable $previous)
    {
        parent::__construct("{$what} failed: ".$previous->getMessage(), 0, $previous);
    }

    /** @return array<string, scalar|null> added to the log entry by Laravel's exception handler */
    public function context(): array
    {
        return $this->context + ['cause' => $this->getPrevious()::class];
    }
}
