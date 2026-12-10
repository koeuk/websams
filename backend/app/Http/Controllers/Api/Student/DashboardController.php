<?php

namespace App\Http\Controllers\Api\Student;

use App\Support\AttendanceRate;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $studentId = $request->user()->id;
        $records = Attendance::where('student_id', $studentId)->get();

        $total = $records->count();
        $summary = [
            'total' => $total,
            'present' => $records->where('status', 'present')->count(),
            'absent' => $records->where('status', 'absent')->count(),
            'late' => $records->where('status', 'late')->count(),
            'excused' => $records->where('status', 'excused')->count(),
            'rate' => $total > 0 ? AttendanceRate::rate($records) : 0,
        ];

        // Per-subject breakdown
        $bySubject = Attendance::with('classSubject.subject')
            ->where('student_id', $studentId)
            ->get()
            ->groupBy('classSubject.subject.name')
            ->map(function ($subjectRecords, $subjectName) {
                $total = $subjectRecords->count();
                $subject = $subjectRecords->first()->classSubject?->subject;
                $rate = $total > 0 ? AttendanceRate::rate($subjectRecords) : 0;
                return [
                    'subject' => $subjectName,
                    'total' => $total,
                    'present' => $subjectRecords->where('status', 'present')->count(),
                    'absent' => $subjectRecords->where('status', 'absent')->count(),
                    'rate' => $rate,
                    'minimum' => \App\Support\AttendanceRules::minimumFor($subject),
                    'standing' => \App\Support\AttendanceRules::standing($rate, $subject),
                    'eligible' => \App\Support\AttendanceRules::eligible($rate, $subject),
                ];
            })->values();

        // Enrolled classes
        $enrolledClasses = $request->user()->enrolledClasses()->with('academicYear')->get(['school_classes.id', 'name', 'section', 'school_classes.academic_year_id']);

        // Cancelled sessions and make-up classes in the next two weeks
        $scheduleChanges = \App\Models\ScheduleChange::with(['classSubject.subject', 'classSubject.schoolClass', 'timeSlot'])
            ->whereHas('classSubject', fn ($q) => $q->whereIn('school_class_id', $enrolledClasses->pluck('id')))
            ->upcoming()
            ->orderBy('date')
            ->get();

        return response()->json([
            'summary' => $summary,
            'bySubject' => $bySubject,
            'enrolledClasses' => $enrolledClasses,
            'scheduleChanges' => $scheduleChanges,
        ]);
    }
}
