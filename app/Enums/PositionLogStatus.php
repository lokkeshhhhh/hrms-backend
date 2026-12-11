<?php

namespace App\Enums;

enum PositionLogStatus: int
{
    case APPROVED = 1;
    case CREATED = 2;
    case UPDATED = 3;

    public static function forLogComments(): array
    {
        return [
            self::APPROVED->value => [
                'comment' => 'Position has been approved.',
            ],
            self::CREATED->value => [
                'comment' => 'New position has been created.',
            ],
            self::UPDATED->value => [
                'comment' => 'Position has been updated.',
            ],
        ];
    }
}
