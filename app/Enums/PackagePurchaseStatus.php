<?php

namespace App\Enums;

enum PackagePurchaseStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Completed => 'Completed',
            self::Failed => 'Failed',
            self::Cancelled => 'Cancelled',
            self::Expired => 'Expired',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Pending->value => self::Pending->label(),
            self::Completed->value => self::Completed->label(),
            self::Failed->value => self::Failed->label(),
            self::Cancelled->value => self::Cancelled->label(),
            self::Expired->value => self::Expired->label(),
        ];
    }
}
