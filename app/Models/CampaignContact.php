<?php

namespace App\Models;

use App\Enums\CampaignContactStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignContact extends Model
{
    use Auditable;

    protected function auditTrackedKeys(): array
    {
        return ['status'];
    }

    protected $fillable = [
        'organization_id',
        'campaign_id',
        'phone',
        'name',
        'context',
        'custom_data',
        'status',
        'attempts',
        'dial_token',
        'duration_seconds',
        'started_at',
        'ended_at',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'custom_data' => 'array',
            'status' => CampaignContactStatus::class,
            'attempts' => 'integer',
            'duration_seconds' => 'integer',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class)->withTrashed();
    }
}
