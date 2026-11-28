<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\CompromisedPasswords;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Rejects default and known-leaked passwords. Part of Password::defaults(). */
final class NotCompromisedPassword implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && CompromisedPasswords::isCompromised($value)) {
            $fail('This password is too common or has been exposed. Choose a different one.');
        }
    }
}
