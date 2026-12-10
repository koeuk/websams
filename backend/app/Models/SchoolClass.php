<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\BelongsToAcademicYear;
use App\Models\Concerns\SerializesCurrentLocale;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class SchoolClass extends Model
{
    use Auditable, BelongsToAcademicYear, HasTranslations, SerializesCurrentLocale, SoftDeletes;

    protected $fillable = ['name', 'section', 'academic_year', 'academic_year_id', 'course_id', 'year_level', 'capacity', 'homeroom_teacher_id'];

    public array $translatable = ['name'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class)->withTrashed();
    }

    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'homeroom_teacher_id')->withTrashed();
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'class_student', 'school_class_id', 'student_id')
            ->withPivot('id', 'enrolled_at', 'left_at', 'status')
            ->wherePivot('status', 'active');
    }

    /** Every enrollment ever, including dropped / transferred / completed students. */
    public function allStudents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'class_student', 'school_class_id', 'student_id')
            ->withPivot('id', 'enrolled_at', 'left_at', 'status');
    }
}
