<?php

namespace App\Support\Masking;

class PhoneMasker implements Masker
{
    public function mask(string $value): string
    {
        $digits = preg_replace('/\D/', '', $value);

        return substr($digits, 0, 4)
            . str_repeat('*', max(strlen($digits) - 7, 0))
            . substr($digits, -3);
    }
}
