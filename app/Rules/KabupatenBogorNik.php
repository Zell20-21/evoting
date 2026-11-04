<?php

namespace App\Rules;

use App\Support\NikBogorValidator;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class KabupatenBogorNik implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || strlen($value) !== 16 || ! ctype_digit($value)) {
            $fail('Nomor Induk Kependudukan (NIK) harus berjumlah tepat 16 digit angka.');

            return;
        }

        $result = NikBogorValidator::validate($value);

        if (! $result['is_kabupaten_bogor']) {
            $fail($result['message']);
        }
    }
}
