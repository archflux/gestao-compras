<?php

declare(strict_types=1);

namespace App\Http\Rules;

use App\Domain\Customer\ValueObjects\Cpf;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class ValidCpf implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Cpf::isValid($value)) {
            $fail('validation.cpf')->translate();
        }
    }
}
