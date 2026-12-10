<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClassSubject;
use App\Support\AttendanceRate;
use App\Support\AttendanceRules;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;

/** Per-class attendance health for the signed-in teacher. */
class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $weeks = 8;
        $since = now()->startOfWeek(CarbonInterface::MONDAY)->subWeeks($weeks - 1);

        $classes = ClassSubject::with(['subject', 'schoolClass.students:users.id,users.name,users.id_number,users.profile_photo'])
            ->where('teacher_id', $request->user()->id)
            ->get();

        $records = Attendance::whereIn('class_subject_id', $classes->pluck('id'))
            ->get(['class_subject_id', 'student_id', 'date', 'status'])
            ->groupBy('class_subject_id');

        $result = $classes->map(function (ClassSubject $cs) use ($records, $since, $weeks) {
            $rows = $records->get($cs->id, collect());
            $subject = $cs->subject;
            $minimum = AttendanceRules::minimumFor($subject);
            $summary = AttendanceRate::summarize($rows);

            // Weekly rate for the last N weeks (null = no sessions that week)
            $trend = collect(range(0, $weeks - 1))->map(function ($i) use ($rows, $since) {
                $start = $since->copy()->addWeeks($i);
                $week = $rows->filter(fn ($r) => $r->date->between($start, $start->copy()->endOfWeek(CarbonInterface::SUNDAY)));
                return ['week' => $start->toDateString(), 'rate' => $week->isEmpty() ? null : AttendanceRate::rate($week), 'records' => $week->count()];
            });

            // Each enrolled student's standing in this class
            $byStudent = $rows->groupBy('student_id');
            $students = $cs->schoolClass?->students->map(function ($student) use ($byStudent, $subject) {
                $own = $byStudent->get($student->id, collect());
                $s = AttendanceRate::summarize($own);
                $rate = $own->isEmpty() ? null : $s['rate'];
                return [
                    'id'        => $student->id,
                    'name'      => $student->name,
                    'id_number' => $student->id_number,
                    'sessions'  => $s['total'],
                    'absent'    => $s['absent'],
                    'late'      => $s['late'],
                    'rate'      => $rate,
                    'standing'  => $rate === null ? 'none' : AttendanceRules::standing($rate, $subject),
                ];
            }) ?? collect();

            return [
                'id'         => $cs->id,
                'class'      => $cs->schoolClass?->name,
                'subject'    => $subject?->name,
                'minimum'    => $minimum,
                'sessions'   => $rows->pluck('date')->map->toDateString()->unique()->count(),
                'students'   => $students->count(),
                'rate'       => $summary['total'] ? $summary['rate'] : null,
                'summary'    => array_intersect_key($summary, array_flip(['present', 'late', 'absent', 'excused'])),
                'standings'  => [
                    'good'    => $students->where('standing', 'good')->count(),
                    'warning' => $students->where('standing', 'warning')->count(),
                    'at_risk' => $students->where('standing', 'at_risk')->count(),
                ],
                'trend'      => $trend,
                'atRisk'     => $students->whereIn('standing', ['at_risk', 'warning'])->sortBy('rate')->values(),
            ];
        })->sortBy('rate')->values();

        return response()->json([
            'classes' => $result,
            'totals'  => [
                'at_risk' => $result->sum('standings.at_risk'),
                'warning' => $result->sum('standings.warning'),
                'rate'    => $result->whereNotNull('rate')->avg('rate') !== null ? (int) round($result->whereNotNull('rate')->avg('rate')) : null,
            ],
        ]);
    }
}
