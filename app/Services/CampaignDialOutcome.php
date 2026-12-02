<?php

namespace App\Services;

use App\Enums\CampaignContactStatus;

final readonly class CampaignDialOutcome
{
    public function __construct(
        public CampaignContactStatus $status,
        public int $durationSeconds,
        public ?string $failureReason = null,
    ) {}
}
