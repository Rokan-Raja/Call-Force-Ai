<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    use Auditable;

    public static function auditEnabled(): bool
    {
        return false;
    }

    protected $fillable = [
        'organization_id',
        'agent_id',
        'created_by',
        'name',
        'outbound_number',
        'status',
        'started_at',
        'completed_at',
        'stopped_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => CampaignStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'stopped_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class)->withTrashed();
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(CampaignContact::class);
    }
}
