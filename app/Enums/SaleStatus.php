<?php

namespace App\Enums;

enum SaleStatus: string
{
    case Draft = 'draft';
    case Validated = 'validated';
    case Cancelled = 'cancelled';
}
