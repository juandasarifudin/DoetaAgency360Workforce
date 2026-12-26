<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case ADMIN = 'admin';
    case RECRUITMENT = 'recruitment';
    case PIC = 'pic';
    case FINANCE = 'finance';
    case WORKER = 'worker';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::ADMIN => 'Admin',
            self::RECRUITMENT => 'Recruitment',
            self::PIC => 'PIC',
            self::FINANCE => 'Finance',
            self::WORKER => 'Worker',
        };
    }
}
