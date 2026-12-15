<?php

namespace App\Enums\Leaves;

enum TimelogAction: string
{
    case Block = 'block';
    case Warn = 'warn';
    case Override = 'override';
}
