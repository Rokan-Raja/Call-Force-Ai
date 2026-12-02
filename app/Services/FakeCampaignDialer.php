<?php

namespace App\Services;

use App\Enums\CampaignContactStatus;
use App\Models\CampaignContact;

class FakeCampaignDialer
{
    public function dial(CampaignContact $contact): CampaignDialOutcome
    {
        $result = random_int(1, 100);

        return match (true) {
            $result <= 60 => new CampaignDialOutcome(
                CampaignContactStatus::Ended,
                random_int(10, 180),
            ),
            $result <= 70 => new CampaignDialOutcome(CampaignContactStatus::Declined, 0),
            $result <= 90 => new CampaignDialOutcome(CampaignContactStatus::Unanswered, 0),
            default => new CampaignDialOutcome(
                CampaignContactStatus::Failed,
                0,
                'The fake dialer failed to connect.',
            ),
        };
    }
}
