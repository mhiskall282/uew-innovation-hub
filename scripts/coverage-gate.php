<?php

declare(strict_types=1);

/*
 * Coverage ratchet for CI: php scripts/coverage-gate.php coverage.xml
 *
 * Reads line and method coverage from a PHPUnit Clover report, prints them as
 * a GitHub annotation, and fails when line coverage falls below the minimum in
 * tests/coverage-minimum.txt. Raise that number whenever coverage goes up, so
 * it can only ever improve (AmaliTech standard §9 asks for full coverage).
 */

const MINIMUM_FILE = __DIR__.'/../tests/coverage-minimum.txt';

$report = $argv[1] ?? 'coverage.xml';
if (! is_file($report)) {
    fwrite(STDERR, "Coverage report {$report} not found.\n");
    exit(2);
}

$metrics = (new SimpleXMLElement((string) file_get_contents($report)))->project->metrics;
$percent = fn (string $covered, string $total): float => (int) $metrics[$total] > 0
    ? round((int) $metrics[$covered] / (int) $metrics[$total] * 100, 2)
    : 100.0;

$lines = $percent('coveredstatements', 'statements');
$methods = $percent('coveredmethods', 'methods');
$minimum = (float) trim((string) @file_get_contents(MINIMUM_FILE));

echo "::notice title=Test coverage::Lines {$lines}% (minimum {$minimum}%), methods {$methods}%\n";

if ($lines < $minimum) {
    echo "::error title=Coverage dropped::Line coverage {$lines}% is below the minimum {$minimum}% in tests/coverage-minimum.txt. Add tests for the new code.\n";
    exit(1);
}
