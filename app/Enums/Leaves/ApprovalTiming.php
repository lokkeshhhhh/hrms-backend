<?php

namespace App\Enums\Leaves;

enum ApprovalTiming: string
{
    case Anytime = 'anytime';
    case BeforeDate = 'before_date';
    case OnOrAfterDate = 'on_or_after_date';
    case AfterDate = 'after_date';
}
