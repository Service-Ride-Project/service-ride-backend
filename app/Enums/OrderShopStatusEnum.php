<?php

namespace App\Enums;

enum OrderShopStatusEnum: int
{
    case Pending = 1;
    case Packed = 2;
    case Shipped = 3;
    case Delivered = 4;

    /**
     * @return string Consumer-facing token, e.g. "shipped".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }

    /**
     * The only stage this one may advance to; null once delivered.
     *
     * @return self|null The next stage in the lifecycle, or null at the end.
     */
    public function next(): ?self
    {
        return match ($this) {
            self::Pending => self::Packed,
            self::Packed => self::Shipped,
            self::Shipped => self::Delivered,
            self::Delivered => null,
        };
    }

    /**
     * Resolve a consumer-facing token back to its stage.
     *
     * @param string $token Token such as "packed".
     * @return self|null The matching stage, or null for an unknown token.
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
