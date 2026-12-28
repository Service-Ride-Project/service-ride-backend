<?php

namespace App\Enums;

/**
 * Gender options a user can have.
 */
enum Gender: string
{
    /**
     * Male gender.
     */
    case Male = 'male';

    /**
     * Female gender.
     */
    case Female = 'female';

    /**
     * Get the translated display label for the gender.
     *
     * @return string Localized label from the `enums.gender` translation group
     */
    public function label(): string
    {
        return __('enums.gender.'.$this->name);
    }
}
