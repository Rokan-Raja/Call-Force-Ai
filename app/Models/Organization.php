<?php

namespace App\Models;

use App\Enums\OrganizationStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organization extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    public static function auditEnabled(): bool
    {
        return false;
    }

    protected function auditCategory(): ?string
    {
        return 'organization';
    }

    protected $fillable = [
        'name',
        'owner_user_id',
        'status',
        'contact_name',
        'contact_email',
        'contact_phone',
        'sms_enabled',
        'call_transfer_enabled',
        'caller_memory_enabled',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrganizationStatus::class,
            'sms_enabled' => 'boolean',
            'call_transfer_enabled' => 'boolean',
            'caller_memory_enabled' => 'boolean',
        ];
    }

    public function agents(): HasMany
    {
        return $this->hasMany(Agent::class);
    }

    public function callTransactions(): HasMany
    {
        return $this->hasMany(CallTransaction::class);
    }

    public function packagePurchases(): HasMany
    {
        return $this->hasMany(PackagePurchase::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }
}
