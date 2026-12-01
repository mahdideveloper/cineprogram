<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class IranMobile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^09\d{9}$/', User::normalizePhone($value))) {
            $fail('شماره موبایل معتبر نیست.');
        }
    }
}
