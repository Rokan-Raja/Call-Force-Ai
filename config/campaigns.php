<?php

return [
    'max_contacts' => (int) env('CAMPAIGN_MAX_CONTACTS', 1000),
    'max_upload_kilobytes' => (int) env('CAMPAIGN_MAX_UPLOAD_KB', 5120),
    'max_concurrent_per_organization' => (int) env('CAMPAIGN_ORG_CONCURRENCY', 2),
    'organization_lock_seconds' => 120,
    'answer_visibility_delay_milliseconds' => 250,
];
