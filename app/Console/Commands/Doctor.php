<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\DeploymentChecks;
use Illuminate\Console\Command;

/**
 * Prints configuration risks for this environment. Exit code 1 when there is
 * a critical finding (or any problem with --strict), so it can gate a deploy.
 */
class Doctor extends Command
{
    protected $signature = 'hub:doctor {--strict : Fail on warnings as well as critical findings}';

    protected $description = 'Check this environment for risky configuration (debug, passwords, mail, storage, indexing)';

    public function handle(): int
    {
        $findings = DeploymentChecks::run();

        if ($findings === []) {
            $this->components->info('No configuration risks found.');

            return self::SUCCESS;
        }

        $this->table(['Level', 'Setting', 'Finding', 'Fix'], array_map(
            fn (array $f) => [strtoupper($f['level']), $f['key'], $f['message'], $f['fix']],
            $findings,
        ));

        $levels = array_column($findings, 'level');
        $failing = in_array('critical', $levels, true) || ($this->option('strict') && in_array('warning', $levels, true));

        return $failing ? self::FAILURE : self::SUCCESS;
    }
}
