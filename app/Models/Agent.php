<?php

namespace App\Models;

use App\Enums\AgentCallType;
use App\Enums\AgentDirection;
use App\Enums\AgentStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Agent extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    public static function auditEnabled(): bool
    {
        return false;
    }

    protected $fillable = [
        'organization_id',
        'name',
        'phone_number',
        'voice',
        'languages',
        'status',
        'direction',
        'call_type',
        'transfer_enabled',
        'transfer_number',
    ];

    protected function casts(): array
    {
        return [
            'status' => AgentStatus::class,
            'direction' => AgentDirection::class,
            'call_type' => AgentCallType::class,
            'languages' => 'array',
            'transfer_enabled' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function callTransactions(): HasMany
    {
        return $this->hasMany(CallTransaction::class);
    }
}
