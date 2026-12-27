<?php

namespace App\Enums;

enum DiscountTypeEnum: int
{
    case Percent = 1;
    case Fixed = 2;

    /**
     * @return string Consumer-facing token, e.g. "percent".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }

    /**
     * @param string $token Consumer-facing token as accepted on input.
     * @return self|null The matching case, or null for an unknown token.
     */
    public static function fromWire(string $token): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->wire() === $token) {
                return $case;
            }
        }

        return null;
    }
}
