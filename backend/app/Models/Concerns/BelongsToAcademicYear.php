<?php

namespace App\Models\Concerns;

use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Links a model to academic_years while keeping a simple "academic_year"
 * string ("2025-2026") for reading and writing:
 *   $class->academic_year = '2025-2026';   // finds or creates the year
 *   $class->academic_year;                  // "2025-2026"
 */
trait BelongsToAcademicYear
{
    public function initializeBelongsToAcademicYear(): void
    {
        $this->append('academic_year');
        $this->with[] = 'academicYear'; // always needed for the appended name
        // The relation would serialize under the same "academic_year" key and
        // overwrite the string, so keep it out of arrays/JSON.
        $this->makeHidden('academicYear');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class)->withTrashed();
    }

    public function getAcademicYearAttribute(): ?string
    {
        return $this->getRelationValue('academicYear')?->name;
    }

    public function setAcademicYearAttribute(?string $value): void
    {
        $this->attributes['academic_year_id'] = $value ? AcademicYear::resolve($value)->id : null;
        $this->unsetRelation('academicYear');
    }

    public function scopeInAcademicYear(Builder $query, string $name): Builder
    {
        return $query->whereHas('academicYear', fn ($q) => $q->where('name', $name));
    }
}
