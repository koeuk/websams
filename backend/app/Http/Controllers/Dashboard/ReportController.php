<?php

namespace App\Http\Controllers\Dashboard;

use App\Support\AttendanceRate;
use App\Support\AttendanceRules;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class ReportController extends Controller
{
    public function index()
    {
        return Inertia::render('Reports/Index', [
            'semesters' => Semester::orderBy('start_date', 'desc')->get(),
            'courses'   => Course::all(['id', 'name', 'code']),
            'classes'   => SchoolClass::all(['id', 'name']),
            'subjects'  => Subject::all(['id', 'name', 'code']),
        ]);
    }

    public function generate(Request $request)
    {
        $report = $this->build($request);

        // Render the report results inline on the same Reports/Index page
        // (filter card on top, generated data below) instead of a separate page.
        return Inertia::render('Reports/Index', $report + [
            'semesters' => Semester::orderBy('start_date', 'desc')->get(),
            'courses'   => Course::all(['id', 'name', 'code']),
            'classes'   => SchoolClass::all(['id', 'name']),
            'subjects'  => Subject::all(['id', 'name', 'code']),
        ]);
    }

    /** The same report as a PDF (for printing and signing) or a CSV. */
    public function export(Request $request)
    {
        $format = $request->query('format') === 'csv' ? 'csv' : 'pdf';
        $report = $this->build($request);
        $name = 'attendance-report-' . $report['period']['from'] . '-to-' . $report['period']['to'];

        if ($format === 'pdf') {
            return Pdf::loadView('exports.report', $report)->setPaper('a4', 'landscape')->download("{$name}.pdf");
        }

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Student ID', 'Student', 'Total', 'Present', 'Late', 'Absent', 'Excused', 'Rate %']);
            foreach ($report['studentSummary'] as $row) {
                fputcsv($out, [$row['student']?->id_number, $row['student']?->name, $row['total'], $row['present'], $row['late'], $row['absent'], $row['excused'], $row['rate']]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Exam eligibility']);
            fputcsv($out, ['Student ID', 'Student', 'Class', 'Subject', 'Sessions', 'Rate %', 'Minimum %', 'Eligible']);
            foreach ($report['eligibility'] as $row) {
                fputcsv($out, [$row['id_number'], $row['student'], $row['class'], $row['subject'], $row['total'], $row['rate'], $row['minimum'], $row['eligible'] ? 'Yes' : 'No']);
            }
            fclose($out);
        }, "{$name}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Everything the report shows, for the page and the exports. */
    private function build(Request $request): array
    {
        $filters    = $request->input('filter', []);
        $semesterId = $filters['semester_id'] ?? null;
        $dateFrom   = $filters['date_from'] ?? null;
        $dateTo     = $filters['date_to'] ?? null;

        if ($semesterId) {
            $semester = Semester::findOrFail($semesterId);
            $dateFrom = $semester->start_date->toDateString();
            $dateTo   = $semester->end_date->toDateString();
        }

        // Resolve date range / semester ourselves, then remove those keys from the
        // `filter` bag so Spatie's QueryBuilder doesn't reject them as invalid filters
        // (it only allows course_id, class_id, subject_id, status below).
        $request->merge([
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
            'filter'    => collect($filters)->except(['semester_id', 'date_from', 'date_to'])->all(),
        ]);
        $request->validate([
            'date_from' => 'required|date',
            'date_to'   => 'required|date|after_or_equal:date_from',
        ]);

        $records = QueryBuilder::for(Attendance::class)
            ->allowedFilters(
                AllowedFilter::callback('course_id',  fn ($q, $v) => $q->whereHas('classSubject.subject', fn ($q) => $q->where('course_id', $v))),
                AllowedFilter::callback('class_id',   fn ($q, $v) => $q->whereHas('classSubject', fn ($q) => $q->where('school_class_id', $v))),
                AllowedFilter::callback('subject_id', fn ($q, $v) => $q->whereHas('classSubject', fn ($q) => $q->where('subject_id', $v))),
                AllowedFilter::exact('status'),
            )
            ->with(['student', 'classSubject.subject.course', 'classSubject.schoolClass', 'timeSlot'])
            ->whereBetween('date', [$dateFrom, $dateTo])
            ->get();

        $summary = fn ($rows) => AttendanceRate::summarize($rows);

        // Per-student summary
        $studentSummary = $records->groupBy('student_id')->map(function ($studentRecords) use ($summary) {
            $s = $summary($studentRecords);
            return [
                'student' => $studentRecords->first()->student,
                'total'   => $s['total'],
                'present' => $s['present'],
                'absent'  => $s['absent'],
                'late'    => $s['late'],
                'excused' => $s['excused'],
                'rate'    => $s['rate'],
            ];
        })->sortByDesc('late')->values();

        // Overall summary
        $s = $summary($records);
        $overall = array_intersect_key($s, array_flip(['total', 'present', 'absent', 'late', 'excused', 'rate']));

        // Exam eligibility: each student in each class-subject against its minimum
        $eligibility = $records->groupBy(fn ($r) => $r->student_id . ':' . $r->class_subject_id)
            ->map(function ($rows) use ($summary) {
                $first = $rows->first();
                $subject = $first->classSubject?->subject;
                $rate = $summary($rows)['rate'];
                return [
                    'student_id' => $first->student_id,
                    'id_number'  => $first->student?->id_number,
                    'student'    => $first->student?->name,
                    'class'      => $first->classSubject?->schoolClass?->name,
                    'subject'    => $subject?->name,
                    'total'      => $rows->count(),
                    'rate'       => $rate,
                    'minimum'    => AttendanceRules::minimumFor($subject),
                    'standing'   => AttendanceRules::standing($rate, $subject),
                    'eligible'   => AttendanceRules::eligible($rate, $subject),
                ];
            })
            ->sortBy([['eligible', 'asc'], ['rate', 'asc']])
            ->values();

        // When absences happen: by weekday and by time slot
        $weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $byWeekday = collect($weekdays)->map(function ($day) use ($records, $summary) {
            $rows = $records->filter(fn ($r) => $r->date->format('D') === $day);
            $s = $summary($rows);
            return ['label' => $day, 'total' => $s['total'], 'absent' => $s['absent'], 'late' => $s['late'], 'rate' => $s['rate']];
        })->filter(fn ($row) => $row['total'] > 0)->values();

        $byTimeSlot = $records->groupBy('time_slot_id')->map(function ($rows) use ($summary) {
            $s = $summary($rows);
            $slot = $rows->first()->timeSlot;
            return [
                'label'  => $slot ? $slot->name . ' (' . substr($slot->start_time, 0, 5) . ')' : 'No slot',
                'sort'   => $slot?->start_time ?? '99',
                'total'  => $s['total'], 'absent' => $s['absent'], 'late' => $s['late'], 'rate' => $s['rate'],
            ];
        })->sortBy('sort')->values();

        // Month by month
        $monthly = $records->groupBy(fn ($r) => $r->date->format('Y-m'))->sortKeys()->map(function ($rows, $month) use ($summary) {
            $s = $summary($rows);
            return ['label' => $month, 'total' => $s['total'], 'absent' => $s['absent'], 'rate' => $s['rate']];
        })->values();

        return [
            'studentSummary' => $studentSummary,
            'overall'        => $overall,
            'eligibility'    => $eligibility,
            'patterns'       => ['weekday' => $byWeekday, 'timeSlot' => $byTimeSlot, 'monthly' => $monthly],
            'period'         => ['from' => $dateFrom, 'to' => $dateTo],
            'semester'       => $semesterId ? Semester::find($semesterId) : null,
            'filters'        => $filters,
        ];
    }
}
