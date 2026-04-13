<?php

namespace App\Enum;

enum OrderStatus: string
{
    case PENDING = 'pending';
    case PROCESSING = 'processing';
    case COMPLITED = 'complited';
    case CANCELLED = 'cancelled';
    case PARTIAL = 'partial';
}