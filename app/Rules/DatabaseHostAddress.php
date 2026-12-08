<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class DatabaseHostAddress implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || (! preg_match('/^[\w\-\.]+$/D', $value) && ! filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6))) {
            $fail('validation.regex')->translate();
        }
    }
}
