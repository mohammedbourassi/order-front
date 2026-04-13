<?php

namespace App\Enum;

enum ItemStatus: string
{
    case PENDING = 'pending';
    case REJECTED = 'rejected';
    case PROCESSING = 'processing';
    case COMPLITED = 'completed';
    case CANCELLED = 'cancelled';
    case PAID = 'paid';
    case REFUNDED = 'refunded';
}