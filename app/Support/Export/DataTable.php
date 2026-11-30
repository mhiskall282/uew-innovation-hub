<?php

declare(strict_types=1);

namespace App\Support\Export;

use Closure;

/**
 * One table of an export: a title, column headings, the rows and an optional
 * totals row. Rows may be a generator, so large tables stream without being
 * held in memory; a generator can be read only once. Totals may be a closure,
 * called after the rows are written, so they can be summed while streaming.
 */
final readonly class DataTable
{
    /**
     * @param  list<string>  $headings
     * @param  iterable<int, list<string|int|float|null>>  $rows
     * @param  list<string|int|float|null>|(Closure(): list<string|int|float|null>)|null  $totals
     */
    public function __construct(
        public string $title,
        public array $headings,
        public iterable $rows,
        private array|Closure|null $totals = null,
    ) {}

    /** @return list<string|int|float|null>|null */
    public function totals(): ?array
    {
        return $this->totals instanceof Closure ? ($this->totals)() : $this->totals;
    }
}
