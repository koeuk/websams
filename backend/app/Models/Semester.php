<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\BelongsToAcademicYear;
use App\Models\Concerns\SerializesCurrentLocale;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Semester extends Model
{
    use Auditable, BelongsToAcademicYear, HasTranslations, SerializesCurrentLocale, SoftDeletes;

    protected $fillable = ['name', 'academic_year', 'academic_year_id', 'start_date', 'end_date', 'is_current'];

    public array $translatable = ['name'];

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
            'end_date' => 'date',
            'is_current' => 'boolean',
        ];
    }
}
