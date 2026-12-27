<?php

namespace App\Enums;

/**
 * Gender recorded on a user profile. Stored as an int in users.gender.
 */
enum GenderEnum: int
{
    case Male = 1;
    case Female = 2;

    /**
     * @return string Consumer-facing token, e.g. "male".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }

    /**
     * @param string $token Consumer-facing token, e.g. "female".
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
