<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case ADMIN = 'admin';
    case HRD = 'hrd';
    case RECRUITMENT = 'recruitment';
    case PIC = 'pic';
    case FINANCE = 'finance';
    case WORKER = 'worker';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::ADMIN => 'Admin',
            self::HRD => 'HRD',
            self::RECRUITMENT => 'Recruitment (Legacy)',
            self::PIC => 'PIC',
            self::FINANCE => 'Finance',
            self::WORKER => 'Pekerja',
        };
    }

    /**
     * Roles that Super Admin may create via user management.
     *
     * @return list<self>
     */
    public static function assignableBySuperAdmin(): array
    {
        return [self::ADMIN, self::FINANCE, self::HRD, self::PIC];
    }
}
