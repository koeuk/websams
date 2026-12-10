<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /** Set to false to skip logging (e.g. seeders, imports). */
    public static bool $enabled = true;

    protected $fillable = [
        'user_id', 'user_name', 'action', 'auditable_type', 'auditable_id', 'auditable_label',
        'old_values', 'new_values', 'ip_address', 'user_agent',
    ];

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    public static function shouldLog(): bool
    {
        return static::$enabled && (! app()->runningInConsole() || app()->runningUnitTests());
    }

    /**
     * Write one entry. $actor defaults to the signed-in user (web or Sanctum).
     */
    public static function record(string $action, ?Model $subject = null, array $old = [], array $new = [], ?User $actor = null, ?string $label = null): ?self
    {
        if (! static::shouldLog()) {
            return null;
        }

        $actor ??= auth()->user() ?? auth('sanctum')->user();
        $request = app()->bound('request') ? request() : null;

        return static::create([
            'user_id'         => $actor?->id,
            'user_name'       => $actor?->name,
            'action'          => $action,
            'auditable_type'  => $subject?->getMorphClass(),
            'auditable_id'    => $subject?->getKey(),
            'auditable_label' => $label ?? ($subject && method_exists($subject, 'auditLabel') ? $subject->auditLabel() : null),
            'old_values'      => $old ?: null,
            'new_values'      => $new ?: null,
            'ip_address'      => $request?->ip(),
            'user_agent'      => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
        ]);
    }
}
