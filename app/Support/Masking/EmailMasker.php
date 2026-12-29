<?php

namespace App\Support\Masking;

class EmailMasker implements Masker
{
    public function mask(string $value): string
    {
        if (! str_contains($value, '@')) {
            return $value;
        }

        [$name, $domain] = explode('@', $value, 2);

        return substr($name, 0, 1)
            . str_repeat('*', max(strlen($name) - 2, 1))
            . substr($name, -1)
            . '@' . $domain;
    }
}
