<?php

namespace App\Enums;

enum AgentCallType: string
{
    case Sip = 'sip';
    case Web = 'web';

    public function label(): string
    {
        return match ($this) {
            self::Sip => 'SIP',
            self::Web => 'Web',
        };
    }

    public static function options(): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(static fn (self $type): string => $type->label(), self::cases()),
        );
    }
}
