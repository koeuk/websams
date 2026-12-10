<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\AttendanceAlert;
use App\Models\ClassSubject;
use App\Models\Notification;
use App\Models\Setting;
use App\Models\User;

/**
 * Sends a notification when a student's attendance in a class-subject drops
 * to "warning" or "at_risk". Each drop alerts once; recovering resets the level
 * so a later drop alerts again.
 *
 *   warning → student + subject teacher
 *   at_risk → student + subject teacher + homeroom teacher + admins
 */
class AttendanceAlerts
{
    /** Returns the level that was alerted, or null when nothing was sent. */
    public static function check(int $studentId, int $classSubjectId): ?string
    {
        if (! (int) Setting::get('attendance_alerts_enabled', 1)) {
            return null;
        }

        $summary = AttendanceRate::summarize(
            Attendance::where('student_id', $studentId)->where('class_subject_id', $classSubjectId)->get(['status'])
        );

        $alert = AttendanceAlert::firstOrNew(['student_id' => $studentId, 'class_subject_id' => $classSubjectId]);

        // Too few sessions to judge yet (one absence out of one is not 0%)
        if ($summary['counted'] < max(1, (int) Setting::get('alert_min_sessions', 3))) {
            return null;
        }

        $classSubject = ClassSubject::with(['subject', 'schoolClass', 'teacher'])->find($classSubjectId);
        $level = AttendanceRules::standing($summary['rate'], $classSubject?->subject);
        $previous = $alert->exists ? $alert->level : 'good';

        $alert->fill(['level' => $level, 'rate' => $summary['rate']]);

        $worse = AttendanceAlert::LEVELS[$level] > AttendanceAlert::LEVELS[$previous];
        if ($worse && $classSubject) {
            static::notify($level, $summary['rate'], $studentId, $classSubject);
            $alert->notified_at = now();
        }

        $alert->save();

        return $worse ? $level : null;
    }

    /** Re-check every active enrollment (the daily sweep). Returns how many alerts were sent. */
    public static function sweep(): int
    {
        $sent = 0;
        Attendance::query()->select('student_id', 'class_subject_id')->distinct()
            ->orderBy('student_id')
            ->each(function ($row) use (&$sent) {
                $sent += static::check($row->student_id, $row->class_subject_id) ? 1 : 0;
            });

        return $sent;
    }

    private static function notify(string $level, int $rate, int $studentId, ClassSubject $cs): void
    {
        $student = User::withTrashed()->find($studentId);
        $subject = $cs->subject?->name ?? 'a subject';
        $class = $cs->schoolClass?->name;
        $min = AttendanceRules::minimumFor($cs->subject);
        $atRisk = $level === 'at_risk';
        $type = $atRisk ? 'attendance_at_risk' : 'attendance_warning';
        $data = ['student_id' => $studentId, 'class_subject_id' => $cs->id, 'rate' => $rate, 'minimum' => $min, 'level' => $level];

        $rows = [[
            'user_id'  => $studentId,
            'title'    => $atRisk ? 'Attendance below minimum' : 'Attendance warning',
            'message'  => $atRisk
                ? "Your attendance in {$subject} is {$rate}%, below the {$min}% minimum. You may not be eligible for the exam."
                : "Your attendance in {$subject} is {$rate}%. Keep it above {$min}% to stay eligible.",
            'link_url' => '/attendance',
        ]];

        $staffMessage = "{$student?->name} ({$class}) has {$rate}% attendance in {$subject}"
            . ($atRisk ? ", below the {$min}% minimum." : ', close to the minimum.');
        $staffTitle = $atRisk ? 'Student below minimum attendance' : 'Student attendance warning';

        $staff = collect([$cs->teacher_id]);
        if ($atRisk) {
            $staff->push($cs->schoolClass?->homeroom_teacher_id);
            $staff = $staff->merge(User::where('role', 'admin')->where('status', 'active')->pluck('id'));
        }

        foreach ($staff->filter()->unique() as $userId) {
            $isAdmin = $userId !== $cs->teacher_id && $userId !== $cs->schoolClass?->homeroom_teacher_id;
            $rows[] = [
                'user_id'  => $userId,
                'title'    => $staffTitle,
                'message'  => $staffMessage,
                'link_url' => $isAdmin ? "/admin/student-tracking?student={$studentId}" : '/attendance',
            ];
        }

        foreach ($rows as $row) {
            Notification::create($row + ['type' => $type, 'data' => $data, 'is_read' => false]);
        }
    }
}
