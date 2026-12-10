<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Enums\UserStatus;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'phone', 'year_level', 'id_number', 'gender', 'date_of_birth', 'address', 'profile_photo', 'status', 'guardian_name', 'guardian_phone', 'enrollment_date', 'department', 'qualification', 'hire_date'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    protected $appends = ['gender_label', 'year_level_label'];

    /** @use HasFactory<UserFactory> */
    use Auditable, HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'date_of_birth'     => 'date',
            'enrollment_date'   => 'date',
            'hire_date'         => 'date',
            'status'            => UserStatus::class,
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function teachingClasses(): HasMany
    {
        return $this->hasMany(ClassSubject::class, 'teacher_id');
    }

    public function enrolledClasses(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'class_student', 'student_id', 'school_class_id')
            ->withPivot('id', 'enrolled_at', 'left_at', 'status')
            ->wherePivot('status', 'active');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'student_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /** Gender display name in the current locale (users.gender stores the code). */
    public function getGenderLabelAttribute(): ?string
    {
        return \App\Models\Gender::labelFor($this->gender);
    }

    /** Year level display name in the current locale (users.year_level stores the level number). */
    public function getYearLevelLabelAttribute(): ?string
    {
        return \App\Models\YearLevel::labelFor($this->year_level);
    }
}
