<?php

namespace App\Enums;

enum UserRole: string
{
    case Client = 'client';
    case SuperAdmin = 'super_admin';
    case Finance = 'finance';
    case Support = 'support';

    public static function staff(): array
    {
        return [
            self::SuperAdmin,
            self::Finance,
            self::Support,
        ];
    }

    public static function values(): array
    {
        return array_map(
            static fn (self $role): string => $role->value,
            self::cases()
        );
    }

    public function isStaff(): bool
    {
        return in_array($this, self::staff(), true);
    }
}
