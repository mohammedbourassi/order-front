<?php

namespace App\Enum;

enum UserRole: string
{
    case CLIENT = "Client";
    case FREELANCER = "Freelancer";
    case ADMIN = "Admin";

    public function toRoles(): array
    {
        return match ($this) {
            self::CLIENT => ['ROLE_CLIENT'],

            self::FREELANCER => [
                'ROLE_CLIENT',
                'ROLE_FREELANCER'
            ],

            self::ADMIN => [
                'ROLE_CLIENT',
                'ROLE_FREELANCER',
                'ROLE_ADMIN'
            ],
        };
    }
}