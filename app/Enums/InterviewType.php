<?php

namespace App\Enums;

enum InterviewType: int
{
    // case ASSESSMENT = 1;
    // case HR = 2;
    case PERSONAL = 1;
    case SKILL = 2;

    public function displayText(): string
    {
        return match ($this) {
            // self::ASSESSMENT => 'Assessment',
            // self::HR => 'HR',
            self::PERSONAL => 'Personal',
            self::SKILL => 'Skill',
        };
    }
}
