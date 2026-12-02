<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CallTransaction extends Model
{
    use Auditable, HasFactory;

    protected function auditCategory(): ?string
    {
        return 'transaction';
    }

    protected $fillable = [
        'organization_id',
        'agent_id',
        'cost',
        'revenue',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            'revenue' => 'decimal:2',
            'profit' => 'decimal:2',
            'occurred_at' => 'datetime',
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
}
