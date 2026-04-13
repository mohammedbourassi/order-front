<?php

namespace App\Enum;

enum UserRole: int
{
    case CLIENT = 1;
    case FREELANCER = 2;
    case ADMIN = 3;

    public function toRole(): string
    {
        return match ($this) {
            self::CLIENT => 'ROLE_CLIENT',
            self::FREELANCER => 'ROLE_FREELANCER',
            self::ADMIN => 'ROLE_ADMIN',
        };
    }
}