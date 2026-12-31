<?php

namespace App\Enums;

/** Where a requested adjustment or reversal stands. */
enum LedgerRequestStatusEnum: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
