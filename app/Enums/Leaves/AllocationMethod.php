<?php

namespace App\Enums\Leaves;

enum AllocationMethod: string
{
    case Automatic = 'automatic';
    case Manual = 'manual';
    case EventBased = 'event_based';
}
