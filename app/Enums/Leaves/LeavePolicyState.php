<?php

namespace App\Enums\Leaves;

enum LeavePolicyState: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
