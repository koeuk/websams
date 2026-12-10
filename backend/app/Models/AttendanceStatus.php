<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\SerializesCurrentLocale;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Translatable\HasTranslations;

class AttendanceStatus extends Model
{
    use Auditable, HasTranslations, SerializesCurrentLocale;

    public const PRESENT = 'present';
    public const LATE    = 'late';
    public const ABSENT  = 'absent';
    public const EXCUSED = 'excused';

    protected $fillable = ['code', 'name', 'color', 'weight', 'counts_in_total', 'is_system', 'is_active', 'sort_order'];

    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'weight'          => 'float',
            'counts_in_total' => 'boolean',
            'is_system'       => 'boolean',
            'is_active'       => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('attendance_statuses'));
        static::deleted(fn () => Cache::forget('attendance_statuses'));
    }

    /** All statuses keyed by code, cached. */
    public static function cached(): Collection
    {
        // Cache plain attribute arrays, not models: the cache store refuses to unserialize
        // objects (cache.serializable_classes = false), which would return __PHP_Incomplete_Class
        $rows = Cache::rememberForever('attendance_statuses', fn () => static::query()->orderBy('sort_order')->get()
            ->map(fn (self $model) => $model->getAttributes())->all());

        return static::hydrate($rows)->keyBy('code');
    }

    /** Codes that may be used for new records. */
    public static function activeCodes(): array
    {
        return static::cached()->where('is_active', true)->keys()->all();
    }

    /** [{value, label, color}] for select boxes. */
    public static function options(): array
    {
        return static::cached()->where('is_active', true)->map(fn (self $s) => [
            'value' => $s->code,
            'label' => $s->name,
            'color' => $s->color,
        ])->values()->all();
    }
}
