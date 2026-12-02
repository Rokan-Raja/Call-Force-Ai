<?php

namespace App\Enums;

enum CampaignContactStatus: string
{
    case Pending = 'pending';
    case Dialing = 'dialing';
    case InProgress = 'in_progress';
    case Ended = 'ended';
    case Declined = 'declined';
    case Unanswered = 'unanswered';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    /**
     * @return list<self>
     */
    public static function terminal(): array
    {
        return [
            self::Ended,
            self::Declined,
            self::Unanswered,
            self::Failed,
            self::Cancelled,
        ];
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Dialing => 'Dialing',
            self::InProgress => 'In progress',
            self::Ended => 'Ended',
            self::Declined => 'Declined',
            self::Unanswered => 'Unanswered',
            self::Failed => 'Failed',
            self::Cancelled => 'Cancelled',
        };
    }
}
