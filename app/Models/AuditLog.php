<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    public const CATEGORY_TRANSACTION = 'transaction';

    public const CATEGORY_AUTH = 'auth';

    public const CATEGORY_DOMAIN = 'domain';

    public const CATEGORY_ORGANIZATION = 'organization';

    public const CATEGORY_SYSTEM = 'system';

    public const ACTOR_USER = 'user';

    public const ACTOR_SYSTEM = 'system';

    public const ACTOR_WEBHOOK = 'webhook';

    public const ACTOR_JOB = 'job';

    public const ACTOR_COMMAND = 'command';

    protected $fillable = [
        'user_id',
        'actor_type',
        'correlation_id',
        'request_id',
        'event',
        'category',
        'subject_type',
        'subject_id',
        'description',
        'properties',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $hidden = [
        'properties',
        'old_values',
        'new_values',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    public function scopeActorType(Builder $query, string $actorType): Builder
    {
        return $query->where('actor_type', $actorType);
    }

    public function scopeBetweenDates(Builder $query, ?string $from, ?string $to): Builder
    {
        if ($from !== null && $from !== '') {
            $query->where('created_at', '>=', $from.' 00:00:00');
        }

        if ($to !== null && $to !== '') {
            $query->where('created_at', '<=', $to.' 23:59:59');
        }

        return $query;
    }

    public function actorLabel(): string
    {
        if ($this->user !== null) {
            return $this->user->name;
        }

        return match ($this->actor_type) {
            self::ACTOR_WEBHOOK => 'Webhook',
            self::ACTOR_JOB => 'Background job',
            self::ACTOR_COMMAND => 'Command',
            default => 'System',
        };
    }
}
