<?php

namespace App\Models;

use App\Enums\PackagePurchaseStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackagePurchase extends Model
{
    use Auditable, HasFactory;

    protected function auditCategory(): ?string
    {
        return 'transaction';
    }

    protected $fillable = [
        'organization_id',
        'package_id',
        'amount',
        'currency',
        'credits',
        'status',
        'gateway',
        'gateway_reference',
        'purchased_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'credits' => 'decimal:2',
            'status' => PackagePurchaseStatus::class,
            'purchased_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class)->withTrashed();
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class)->withTrashed();
    }
}
