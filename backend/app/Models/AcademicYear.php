<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademicYear extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['name', 'start_date', 'end_date', 'is_current'];

    /** Only one record can be "current" at a time. */
    protected static function booted(): void
    {
        static::saved(function (self $model) {
            if ($model->is_current && $model->wasChanged('is_current') || ($model->is_current && $model->wasRecentlyCreated)) {
                static::whereKeyNot($model->getKey())->where('is_current', true)->update(['is_current' => false]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date'   => 'date',
            'is_current' => 'boolean',
        ];
    }

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    /**
     * Find a year by its "YYYY-YYYY" name, creating it if needed.
     * New years default to 1 September – 31 August.
     */
    public static function resolve(string $name): self
    {
        $name = trim($name);

        return static::withTrashed()->firstOrCreate(['name' => $name], self::defaultDates($name));
    }

    public static function current(): ?self
    {
        return static::where('is_current', true)->first()
            ?? static::whereDate('start_date', '<=', now())->whereDate('end_date', '>=', now())->first();
    }

    private static function defaultDates(string $name): array
    {
        if (preg_match('/^(\d{4})\s*-\s*(\d{4})$/', $name, $m)) {
            return ['start_date' => "{$m[1]}-09-01", 'end_date' => "{$m[2]}-08-31"];
        }

        return ['start_date' => now()->startOfYear()->toDateString(), 'end_date' => now()->endOfYear()->toDateString()];
    }
}
