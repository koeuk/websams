<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\Subject;

/** Thresholds for warnings and exam eligibility. */
class AttendanceRules
{
    /** Minimum rate to sit the exam: the subject's own value, else the system setting. */
    public static function minimumFor(?Subject $subject = null): int
    {
        return $subject?->min_attendance_percent ?? (int) Setting::get('min_attendance_percent', 80);
    }

    public static function warningLevel(): int
    {
        return (int) Setting::get('warning_percent', 85);
    }

    /** good / warning / at_risk for a rate against a subject's minimum. */
    public static function standing(int $rate, ?Subject $subject = null): string
    {
        $min = static::minimumFor($subject);
        if ($rate < $min) {
            return 'at_risk';
        }

        return $rate < max($min, static::warningLevel()) ? 'warning' : 'good';
    }

    public static function eligible(int $rate, ?Subject $subject = null): bool
    {
        return $rate >= static::minimumFor($subject);
    }
}
