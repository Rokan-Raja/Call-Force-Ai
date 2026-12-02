<?php

namespace App\Models\Concerns;

use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Automatically writes an audit entry for created/updated/deleted events.
 *
 * Override the following methods per model:
 * - auditEnabled()       : return false to opt out (default true)
 * - auditCategory()      : category string (default "domain")
 * - auditExcludeKeys()   : attribute keys to skip
 * - auditTrackedKeys()   : if non-empty, updates are only logged when one of
 *                          these keys changes (useful for high-volume models)
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            if (! $model->shouldAudit()) {
                return;
            }

            app(AuditLogService::class)->log(
                $model->auditEventName('created'),
                $model->auditDescription('created'),
                $model,
                category: $model->auditCategoryValue(),
                newValues: $model->auditAttributes(),
            );
        });

        static::updated(function (Model $model): void {
            if (! $model->shouldAudit()) {
                return;
            }

            $changed = array_keys($model->auditChangedAttributes());

            if ($changed === []) {
                return;
            }

            $tracked = $model->auditTrackedKeys();

            if ($tracked !== [] && array_intersect($changed, $tracked) === []) {
                return;
            }

            $original = $model->getOriginal();
            $current = $model->getAttributes();

            app(AuditLogService::class)->log(
                $model->auditEventName('updated'),
                $model->auditDescription('updated'),
                $model,
                category: $model->auditCategoryValue(),
                oldValues: array_intersect_key($original, array_flip($changed)),
                newValues: array_intersect_key($current, array_flip($changed)),
            );
        });

        static::deleted(function (Model $model): void {
            if (! $model->shouldAudit()) {
                return;
            }

            app(AuditLogService::class)->log(
                $model->auditEventName('deleted'),
                $model->auditDescription('deleted'),
                $model,
                category: $model->auditCategoryValue(),
                oldValues: $model->auditAttributes(),
            );
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(function (Model $model): void {
                if (! $model->shouldAudit()) {
                    return;
                }

                app(AuditLogService::class)->log(
                    $model->auditEventName('restored'),
                    $model->auditDescription('restored'),
                    $model,
                    category: $model->auditCategoryValue(),
                    newValues: $model->auditAttributes(),
                );
            });
        }
    }

    public static function auditEnabled(): bool
    {
        return true;
    }

    public function shouldAudit(): bool
    {
        return static::auditEnabled();
    }

    /**
     * @return array<string, mixed>
     */
    public function auditAttributes(): array
    {
        return array_diff_key(
            $this->getAttributes(),
            array_flip($this->auditExcludeKeys()),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function auditChangedAttributes(): array
    {
        $changed = [];
        $exclude = $this->auditExcludeKeys();

        foreach ($this->getDirty() as $key => $value) {
            if (in_array($key, $exclude, true)) {
                continue;
            }

            $changed[$key] = $value;
        }

        return $changed;
    }

    public function auditCategoryValue(): string
    {
        return $this->auditCategory() ?? 'domain';
    }

    public function auditEventName(string $action): string
    {
        return Str::snake(class_basename($this)).'.'.$action;
    }

    public function auditDescription(string $action): string
    {
        $label = class_basename($this);
        $identifier = $this->auditIdentifier();

        return $identifier !== null
            ? "{$label} '{$identifier}' {$action}."
            : "{$label} {$action}.";
    }

    protected function auditCategory(): ?string
    {
        return null;
    }

    /**
     * @return list<string>
     */
    protected function auditExcludeKeys(): array
    {
        return [];
    }

    /**
     * @return list<string>
     */
    protected function auditTrackedKeys(): array
    {
        return [];
    }

    private function auditIdentifier(): ?string
    {
        foreach (['name', 'email', 'reference'] as $key) {
            $value = $this->getAttribute($key);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }
}
