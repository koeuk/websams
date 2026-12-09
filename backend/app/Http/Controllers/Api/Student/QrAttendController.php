<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClassStudent;
use App\Models\QrSession;
use App\Models\Setting;
use Illuminate\Http\Request;

class QrAttendController extends Controller
{
    public function attend(Request $request)
    {
        $data = $request->validate([
            'token'     => 'required|string|max:64',
            'latitude'  => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'device_id' => 'nullable|string|max:100',
        ]);

        $student = $request->user();
        $session = $this->findSession($data['token'], $student->id);

        if (!$session) {
            return response()->json(['message' => 'This code is invalid or has expired.'], 404);
        }

        $enrolled = ClassStudent::active()
            ->where('school_class_id', $session->classSubject?->school_class_id)
            ->where('student_id', $student->id)
            ->exists();

        if (!$enrolled) {
            return response()->json(['message' => 'You are not enrolled in this class.'], 403);
        }

        // Location check
        if ($session->requiresLocation()) {
            if (!isset($data['latitude'], $data['longitude'])) {
                return response()->json(['message' => 'Location is required for this class. Please allow location access and try again.', 'code' => 'location_required'], 422);
            }
            $distance = $session->distanceTo((float) $data['latitude'], (float) $data['longitude']);
            if ($distance > $session->radius_m) {
                return response()->json([
                    'message'  => 'You are too far from the classroom to check in.',
                    'code'     => 'too_far',
                    'distance' => (int) round($distance),
                ], 422);
            }
        }

        $key = [
            'class_subject_id' => $session->class_subject_id,
            'student_id'       => $student->id,
            'date'             => $session->date->toDateString(),
            'time_slot_id'     => $session->time_slot_id,
        ];

        if (Attendance::where($key)->exists()) {
            return response()->json(['message' => 'Your attendance is already recorded for this class.'], 409);
        }

        [$status, $minutesLate] = $this->lateness($session);

        Attendance::create($key + [
            'status'        => $status,
            'minutes_late'  => $minutesLate,
            'method'        => 'qr',
            'check_in_at'   => now(),
            'qr_session_id' => $session->id,
            'recorded_by'   => $session->teacher_id,
            'latitude'      => $data['latitude'] ?? null,
            'longitude'     => $data['longitude'] ?? null,
            'ip_address'    => $request->ip(),
            'device_id'     => $data['device_id'] ?? $request->header('X-Device-Id'),
            'user_agent'    => substr((string) $request->userAgent(), 0, 255),
        ]);

        return response()->json([
            'message'      => $status === 'late'
                ? "Attendance recorded. You are {$minutesLate} minutes late."
                : 'Attendance recorded successfully.',
            'status'       => $status,
            'minutes_late' => $minutesLate,
        ]);
    }

    /** A static token matches directly; a rotating code is checked against the student's open sessions. */
    private function findSession(string $code, int $studentId): ?QrSession
    {
        $static = QrSession::open()->where('rotate_seconds', 0)->where('token', strtoupper(trim($code)))->first();
        if ($static) {
            return $static;
        }

        $classIds = ClassStudent::active()->where('student_id', $studentId)->pluck('school_class_id');

        return QrSession::open()
            ->where('rotate_seconds', '>', 0)
            ->whereHas('classSubject', fn ($q) => $q->whereIn('school_class_id', $classIds))
            ->get()
            ->first(fn (QrSession $s) => $s->accepts($code));
    }

    /** Present, or late when past the slot start plus the allowed minutes. */
    private function lateness(QrSession $session): array
    {
        $start = $session->startsAt();
        if (!$start) {
            return ['present', null];
        }

        $allowed = $session->late_after_minutes ?? (int) Setting::get('late_threshold_minutes', 10);
        $minutes = (int) floor($start->diffInMinutes(now(), false));

        return $minutes > $allowed ? ['late', $minutes] : ['present', null];
    }
}
