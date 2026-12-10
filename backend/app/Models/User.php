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

#[Fillable([
    'name', 'name_km', 'title', 'email', 'password', 'role', 'staff_role_id', 'phone', 'year_level', 'id_number', 'national_id',
    'gender', 'date_of_birth', 'address', 'profile_photo', 'status', 'locale', 'telegram_chat_id',
    'course_id', 'batch', 'guardian_name', 'guardian_relationship', 'guardian_phone', 'guardian_email',
    'emergency_contact_name', 'emergency_contact_phone', 'enrollment_date',
    'department', 'qualification', 'employment_type', 'hire_date', 'last_login_at', 'last_login_ip',
])]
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
            'last_login_at'     => 'datetime',
            'status'            => UserStatus::class,
        ];
    }

    public const EMPLOYMENT_TYPES = ['full_time', 'part_time', 'contract', 'visiting'];
    public const TITLES = ['Mr.', 'Ms.', 'Mrs.', 'Dr.', 'Prof.'];
    public const GUARDIAN_RELATIONSHIPS = ['father', 'mother', 'guardian', 'sibling', 'spouse', 'other'];
    public const LOCALES = ['en', 'km', 'zh'];

    public function course(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Course::class)->withTrashed();
    }

    /** Record a successful sign-in without touching updated_at or the audit log. */
    public function recordLogin(?string $ip): void
    {
        $this->forceFill(['last_login_at' => now(), 'last_login_ip' => $ip]);
        $this->timestamps = false;
        $this->saveQuietly();
        $this->timestamps = true;
    }

    public function staffRole(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(StaffRole::class);
    }

    /** Admin permissions; an admin without a staff role has all of them. */
    public function permissions(): array
    {
        if ($this->role !== 'admin') {
            return [];
        }

        return $this->staff_role_id
            ? array_values(array_intersect(array_keys(StaffRole::PERMISSIONS), $this->staffRole?->permissions ?? []))
            : array_keys(StaffRole::PERMISSIONS);
    }

    public function hasPermission(string $permission): bool
    {
        // attendance.manage includes viewing
        $have = $this->permissions();

        return in_array($permission, $have, true) || ($permission === 'attendance.view' && in_array('attendance.manage', $have, true));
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
