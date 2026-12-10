<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Records created / updated / deleted / restored events in audit_logs,
 * keeping only the fields that actually changed.
 *
 * A model may define:
 *   protected array $auditExclude = [...];      extra fields to skip
 *   public function auditAction(string $event, array $old, array $new): string   rename an event (e.g. "locked")
 *   public function auditLabel(): ?string        human label kept with the entry
 *   protected function auditRedact(array $values): array   hide secrets before saving
 */
trait Auditable
{
    private static array $auditAlwaysExclude = [
        'password', 'remember_token', 'secret', 'created_at', 'updated_at', 'deleted_at',
    ];

    public static function bootAuditable(): void
    {
        static::created(fn ($model) => $model->writeAudit('created', [], $model->auditValues($model->getAttributes())));

        static::updated(function ($model) {
            $changes = $model->auditValues($model->getChanges());
            if (! $changes) {
                return;
            }
            $old = array_intersect_key($model->auditValues($model->getRawOriginal()), $changes);
            $model->writeAudit('updated', $old, $changes);
        });

        static::deleted(function ($model) {
            $soft = method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting();
            $model->writeAudit($soft ? 'deleted' : 'force_deleted', $model->auditValues($model->getRawOriginal()), []);
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(fn ($model) => $model->writeAudit('restored', [], []));
        }
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable')->latest('created_at');
    }

    public function auditLabel(): ?string
    {
        foreach (['name', 'title', 'code', 'email', 'key'] as $field) {
            $value = $this->getAttribute($field);
            if (filled($value)) {
                return is_array($value) ? (string) reset($value) : (string) $value;
            }
        }

        return null;
    }

    protected function writeAudit(string $event, array $old, array $new): void
    {
        $action = method_exists($this, 'auditAction') ? $this->auditAction($event, $old, $new) : $event;
        AuditLog::record($action, $this, $old, $new);
    }

    /** Drop excluded fields and decode JSON strings (translatable columns). */
    protected function auditValues(array $values): array
    {
        $exclude = array_merge(self::$auditAlwaysExclude, $this->auditExclude ?? [], $this->getHidden());
        $values = array_diff_key($values, array_flip($exclude));

        foreach ($values as $key => $value) {
            if (is_string($value) && str_starts_with($value, '{') && is_array($decoded = json_decode($value, true))) {
                $values[$key] = $decoded;
            }
        }

        return method_exists($this, 'auditRedact') ? $this->auditRedact($values) : $values;
    }
}
