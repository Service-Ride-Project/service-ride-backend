<?php

namespace App\Enums;

enum FeeTypeEnum: int
{
    case Flat = 1;
    case Percent = 2;

    /**
     * @return string Consumer-facing token, e.g. "flat".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }

    /**
     * Resolve a consumer-facing token back to its case.
     *
     * @param string $token Token such as "percent".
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
