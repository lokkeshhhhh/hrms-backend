<?php

namespace App\Enums\Leaves;

enum LeaveDuration: string
{
    case Single = 'single';
    case FirstHalf = 'first_half';
    case SecondHalf = 'second_half';

    public function units(): int
    {
        return $this === self::Single ? 100 : 50;
    }

    public function overlaps(self $other): bool
    {
        return $this === self::Single || $other === self::Single || $this === $other;
    }
}
