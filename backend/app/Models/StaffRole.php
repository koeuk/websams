<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffRole extends Model
{
    use Auditable;

    /**
     * Permission => the admin route groups it opens (the part after "admin.").
     * The dashboard and the user's own profile are always allowed.
     */
    public const PERMISSIONS = [
        'users.manage'      => ['users', 'import'],
        'academic.manage'   => ['courses', 'subjects', 'classes', 'class-subjects', 'class-students', 'academic-years', 'semesters', 'holidays'],
        'scheduling.manage' => ['time-slots', 'schedules', 'schedule-changes'],
        'attendance.view'   => ['attendance.index', 'attendance.show', 'attendance.export', 'student-tracking', 'reports'],
        'attendance.manage' => ['attendance', 'bulk-attendance', 'attendance-statuses'],
        'notifications.view'=> ['notifications'],
        'audit.view'        => ['audit-logs'],
        'settings.manage'   => ['settings', 'genders', 'year-levels', 'staff-roles'],
    ];

    public const ALWAYS_ALLOWED = ['dashboard', 'profile'];

    /** Specific routes every admin may open (Settings holds each admin's own Profile section). */
    public const ALWAYS_ALLOWED_ROUTES = ['settings.edit'];

    protected $fillable = ['name', 'description', 'permissions'];

    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** The permission an admin route needs, or null when every admin may open it. */
    public static function permissionForRoute(?string $routeName): ?string
    {
        if (! $routeName || ! str_starts_with($routeName, 'admin.')) {
            return null;
        }
        $name = substr($routeName, 6);
        if (in_array($name, self::ALWAYS_ALLOWED_ROUTES, true)) {
            return null;
        }
        $group = explode('.', $name)[0];
        if (in_array($group, self::ALWAYS_ALLOWED, true)) {
            return null;
        }

        // Most specific match first ("attendance.index" before "attendance")
        $best = null;
        $bestLength = -1;
        foreach (self::PERMISSIONS as $permission => $prefixes) {
            foreach ($prefixes as $prefix) {
                if (($name === $prefix || str_starts_with($name, $prefix . '.')) && strlen($prefix) > $bestLength) {
                    $best = $permission;
                    $bestLength = strlen($prefix);
                }
            }
        }

        return $best ?? 'settings.manage'; // unknown admin routes need the broadest permission
    }
}
