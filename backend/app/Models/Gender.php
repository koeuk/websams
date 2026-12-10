<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\SerializesCurrentLocale;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Translatable\HasTranslations;

class Gender extends Model
{
    use Auditable, HasTranslations, SerializesCurrentLocale;

    protected $fillable = ['code', 'name', 'is_system', 'is_active', 'sort_order'];

    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('genders'));
        static::deleted(fn () => Cache::forget('genders'));
    }

    /** All genders keyed by code, cached. */
    public static function cached(): Collection
    {
        // Cache plain attribute arrays, not models: the cache store refuses to unserialize
        // objects (cache.serializable_classes = false), which would return __PHP_Incomplete_Class
        $rows = Cache::rememberForever('genders', fn () => static::query()->orderBy('sort_order')->get()
            ->map(fn (self $model) => $model->getAttributes())->all());

        return static::hydrate($rows)->keyBy('code');
    }

    /** Codes that may be chosen for a user. */
    public static function activeCodes(): array
    {
        return static::cached()->where('is_active', true)->keys()->all();
    }

    /** [{value, label}] for select boxes. */
    public static function options(): array
    {
        return static::cached()->where('is_active', true)->map(fn (self $gender) => [
            'value' => $gender->code,
            'label' => $gender->name,
        ])->values()->all();
    }

    /** Display name for a stored code (falls back to the code itself). */
    public static function labelFor(?string $code): ?string
    {
        if ($code === null || $code === '') {
            return null;
        }

        return static::cached()->get($code)?->name ?? $code;
    }
}
