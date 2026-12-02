<?php

namespace App\Models;

use App\Enums\PackageStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Package extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    public static function auditEnabled(): bool
    {
        return false;
    }

    protected $fillable = [
        'name',
        'description',
        'price',
        'credits',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'credits' => 'decimal:2',
            'status' => PackageStatus::class,
        ];
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(PackagePurchase::class);
    }
}
