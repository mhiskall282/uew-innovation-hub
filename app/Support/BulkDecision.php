<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ApplicationStatus;

/** One decision applied to several applications at once, as chosen on the review queue. */
final readonly class BulkDecision
{
    /** @param list<int> $applicationIds */
    public function __construct(
        public array $applicationIds,
        public ApplicationStatus $status,
        public bool $emailApplicants,
    ) {}
}
