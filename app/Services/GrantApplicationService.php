<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\GrantStatus;
use App\Mail\GrantStatusUpdatedMail;
use App\Models\GrantApplication;
use App\Models\User;
use App\Support\BestEffort;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Review of legacy grant applications submitted before member accounts and
 * programmes existed. New applications go through programmes
 * (ApplicationService); these records are kept so no data is lost.
 */
final class GrantApplicationService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** Records a decision. Whether to e-mail the applicant is the caller's choice: see notifyApplicant(). */
    public function review(GrantApplication $application, GrantStatus $status, ?string $notes, User $reviewer): GrantApplication
    {
        DB::transaction(function () use ($application, $status, $notes, $reviewer) {
            $application->status = $status;
            $application->reviewer_notes = $notes;
            $application->reviewed_by = $reviewer->id;
            $application->reviewed_at = now();

            $changes = $this->audit->diff($application);
            unset($changes['reviewed_at']);
            $application->save();

            $this->audit->record(
                'grant.reviewed',
                "Set application {$application->reference_no} to \"{$status->label()}\"",
                $application,
                $changes,
            );
        });

        return $application;
    }

    /** E-mails the applicant their current status. */
    public function notifyApplicant(GrantApplication $application): void
    {
        BestEffort::run('Grant decision e-mail', fn () => Mail::to($application->email)->queue(new GrantStatusUpdatedMail($application)), ['grant' => $application->id]);
    }
}
