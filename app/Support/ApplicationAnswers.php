<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\UploadedFile;

/** The validated contents of an application form: typed answers plus uploaded files, keyed by field. */
final readonly class ApplicationAnswers
{
    /**
     * @param  array<string, mixed>  $answers
     * @param  array<string, UploadedFile>  $files
     */
    public function __construct(
        public array $answers,
        public array $files = [],
    ) {}
}
