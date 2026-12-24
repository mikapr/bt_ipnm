<?php

namespace App\Http\Requests;

trait NormalizesPhone
{
    protected function prepareForValidation(): void
    {
        if (! $this->has('phone')) {
            return;
        }

        $digits = preg_replace('/\D/', '', (string) $this->input('phone'));
        if (strlen($digits) === 11 && ($digits[0] === '7' || $digits[0] === '8')) {
            $digits = '7'.substr($digits, 1);
        }

        $this->merge(['phone' => strlen($digits) === 11 ? '+'.$digits : $this->input('phone')]);
    }
}
