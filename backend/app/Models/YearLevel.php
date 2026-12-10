<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\SerializesCurrentLocale;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Translatable\HasTranslations;

class YearLevel extends Model
{
    use Auditable, HasTranslations, SerializesCurrentLocale;

    protected $fillable = ['level', 'name', 'is_active', 'sort_order'];

    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'level'     => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('year_levels'));
        static::deleted(fn () => Cache::forget('year_levels'));
    }

    /** All year levels keyed by level number, cached. */
    public static function cached(): Collection
    {
        // Cache plain attribute arrays, not models: the cache store refuses to unserialize
        // objects (cache.serializable_classes = false), which would return __PHP_Incomplete_Class
        $rows = Cache::rememberForever('year_levels', fn () => static::query()->orderBy('sort_order')->orderBy('level')->get()
            ->map(fn (self $model) => $model->getAttributes())->all());

        return static::hydrate($rows)->keyBy('level');
    }

    /** Level numbers that may be chosen for a student or class. */
    public static function activeLevels(): array
    {
        return static::cached()->where('is_active', true)->keys()->all();
    }

    /** [{value, label}] for select boxes. */
    public static function options(): array
    {
        return static::cached()->where('is_active', true)->map(fn (self $yearLevel) => [
            'value' => $yearLevel->level,
            'label' => $yearLevel->name,
        ])->values()->all();
    }

    /** Display name for a stored level (falls back to "Year n"). */
    public static function labelFor(int|string|null $level): ?string
    {
        if ($level === null || $level === '') {
            return null;
        }

        return static::cached()->get((int) $level)?->name ?? 'Year '.$level;
    }

    /** Users and classes that use this level. */
    public function usage(): array
    {
        return [
            'students' => User::where('year_level', $this->level)->count(),
            'classes'  => SchoolClass::where('year_level', $this->level)->count(),
        ];
    }
}
