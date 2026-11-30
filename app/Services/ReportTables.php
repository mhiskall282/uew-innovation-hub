<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Affiliation;
use App\Support\DateRange;
use App\Support\Demographics;
use App\Support\Export\DataTable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Turns the Hub report (InsightsService::build) into tables for CSV and Excel,
 * with the same sections and figures as the PDF. Demographics stay totals.
 */
final class ReportTables
{
    /**
     * @param  array<string, mixed>  $data  output of InsightsService::build()
     * @param  list<string>  $sections  keys of ReportController::SECTIONS
     * @return list<DataTable>
     */
    public function build(array $data, array $sections): array
    {
        $tables = [$this->summary($data['totals'], $data['range'])];
        foreach ($sections as $section) {
            array_push($tables, ...match ($section) {
                'programmes' => [$this->programmes($data['programs'])],
                'membership' => $this->membership($data),
                'inclusion' => $this->inclusion($data),
                'incubation' => [$this->budgets($data['budgets'], $data['totals'])],
                'engagement' => [$this->leaders($data['leaders'], $data['range'])],
                default => [],
            });
        }

        return $tables;
    }

    /** @param array<string, int|float|null> $t */
    private function summary(array $t, DateRange $range): DataTable
    {
        return new DataTable('Summary', ['Measure', 'Value', 'Notes'], [
            ['Period', $range->describe(), ''],
            ['New members', (int) $t['members_new'], ((int) $t['members_total']).' members in total'],
            ['New members with a verified e-mail', (int) $t['verified_new'], ''],
            ['Applications submitted', (int) $t['applications'], ''],
            ['Applications accepted', (int) $t['approved'], 'Decided in the period'],
            ['Acceptance rate %', $t['acceptance'], 'Of approved and rejected decisions'],
            ['Open programmes', (int) $t['open_programs'], 'Right now'],
            ['Progress reports', (int) $t['reports'], 'Reporting period ended in the period'],
            ['Funds disbursed (GHS)', round((float) $t['disbursed'], 2), ''],
            ['Funds spent (GHS)', round((float) $t['spent'], 2), 'Self-reported by teams'],
            ['People reached', (int) $t['reached'], 'By funded teams'],
        ]);
    }

    /** @param Collection<int, \stdClass> $programs */
    private function programmes(Collection $programs): DataTable
    {
        return new DataTable('Programmes', ['Programme', 'Type', 'Status', 'Opens', 'Closes', 'Capacity', 'Applications', 'Pending', 'Approved', 'Rejected', 'Acceptance %'],
            $programs->map(fn ($row) => [
                $row->program->title,
                $row->program->type->label(),
                $row->program->status->label(),
                $row->program->opens_at?->format('Y-m-d') ?? '',
                $row->program->closes_at?->format('Y-m-d') ?? '',
                $row->program->capacity,
                $row->total,
                $row->pending,
                $row->approved,
                $row->rejected,
                $row->acceptance,
            ])->values()->all());
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<DataTable>
     */
    private function membership(array $data): array
    {
        return [
            new DataTable('New members by month', ['Month', 'New members'],
                collect($data['months'])->map(fn ($n, $m) => [Carbon::createFromFormat('!Y-m', $m)->format('M Y'), $n])->values()->all()),
            $this->shares('Affiliation', 'Affiliation', collect($data['affiliations'])->mapWithKeys(fn ($n, $a) => [Affiliation::tryFrom((string) $a)?->label() ?? (string) $a => $n])),
            $this->shares('Interests', 'Interest', collect($data['interests'])),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<DataTable>
     */
    private function inclusion(array $data): array
    {
        $genders = collect(Demographics::GENDERS + ['' => 'Not given'])->mapWithKeys(fn ($label, $key) => [$label => (int) ($data['genders'][$key] ?? 0)]);

        return [
            $this->shares('Gender', 'Gender', $genders),
            $this->shares('Age', 'Age band', collect($data['ageBands'])),
            $this->shares('Region', 'Region', collect($data['regions'])),
        ];
    }

    /**
     * @param  Collection<int, \stdClass>  $budgets
     * @param  array<string, int|float|null>  $t
     */
    private function budgets(Collection $budgets, array $t): DataTable
    {
        return new DataTable('Incubation budgets', ['Programme', 'Teams accepted', 'Teams reporting', 'Reports', 'Funding (GHS)', 'Received (GHS)', 'Spent (GHS)', 'Balance (GHS)', 'Burn %', 'People reached'],
            $budgets->map(fn ($row) => [
                $row->program->title, $row->accepted, $row->reporting, $row->reports,
                round($row->funding, 2), round($row->received, 2), round($row->spent, 2), round($row->received - $row->spent, 2),
                $row->burn, $row->reached,
            ])->values()->all(),
            ['Total', '', '', '', round((float) $budgets->sum('funding'), 2), round((float) $t['disbursed'], 2), round((float) $t['spent'], 2),
                round((float) $t['disbursed'] - (float) $t['spent'], 2), (float) $t['disbursed'] > 0 ? (int) round((float) $t['spent'] / (float) $t['disbursed'] * 100) : null, (int) $t['reached']]);
    }

    /** @param Collection<int, \stdClass> $leaders */
    private function leaders(Collection $leaders, DateRange $range): DataTable
    {
        return new DataTable('Most active members', ['Rank', 'Member', 'Level', 'Badges', $range->isAllTime() ? 'XP (all time)' : 'XP in period'],
            $leaders->values()->map(fn ($leader, $i) => [$i + 1, $leader->user->name ?? 'Former member', $leader->user ? $leader->user->level()['name'] : '', $leader->badges, $leader->xp])->all());
    }

    /** @param Collection<string, int> $counts label => count */
    private function shares(string $title, string $label, Collection $counts): DataTable
    {
        $total = $counts->sum();

        return new DataTable($title, [$label, 'Members', 'Share %'],
            $counts->map(fn ($n, $key) => [(string) $key, (int) $n, $total > 0 ? (int) round($n / $total * 100) : null])->values()->all(),
            ['Total', $total, $total > 0 ? 100 : null]);
    }
}
