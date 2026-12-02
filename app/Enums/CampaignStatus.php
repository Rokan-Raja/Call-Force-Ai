<?php

namespace App\Enums;

enum CampaignStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Paused = 'paused';
    case Stopped = 'stopped';
    case Completed = 'completed';

    /**
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::Queued, self::Running, self::Paused];
    }

    /**
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::active());
    }

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Queued',
            self::Running => 'Running',
            self::Paused => 'Paused',
            self::Stopped => 'Stopped',
            self::Completed => 'Completed',
        };
    }
}
