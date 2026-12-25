<?php

namespace App\Services;

use Illuminate\Support\Str;

class BusinessService
{
    public function __construct()
    {

    }


    public function Registration(string $name): void
    {
        $slug = Str::slug($name) . '-' . Str::random(6);

    }


}
