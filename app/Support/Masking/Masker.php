<?php

namespace App\Support\Masking;

interface Masker
{
    public function mask(string $value): string;
}
