<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\YearLevel;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class StudentTrackingController extends Controller
{
    public function index(Request $request)
    {
        $filters   = $request->input('filter', []);
        $threshold = max(0, min(100, (int) ($filters['threshold'] ?? 80)));

        $dateFrom = null;
        $dateTo   = null;

        if (!empty($filters['semester_id'])) {
            $semester = Semester::find($filters['semester_id']);
            if ($semester) {
                $dateFrom = $semester->start_date->toDateString();
                $dateTo   = $semester->end_date->toDateString();
            }
        } elseif (!empty($filters['academic_year'])) {
            $year = AcademicYear::where('name', $filters['academic_year'])->first();
            if ($year) {
                $dateFrom = $year->start_date->toDateString();
                $dateTo   = $year->end_date->toDateString();
            }
        }

        $students = QueryBuilder::for(User::class)
            ->where('role', 'student')
            ->allowedFilters(
                AllowedFilter::callback('class_id', fn ($q, $v) => $q->whereHas('enrolledClasses', fn ($q) => $q->where('school_classes.id', $v))),
                AllowedFilter::exact('year_level'),
                AllowedFilter::callback('search', fn ($q, $v) => $q->where(fn ($q) => $q
                    ->where('name', 'like', "%{$v}%")
                    ->orWhere('email', 'like', "%{$v}%")
                    ->orWhere('id_number', 'like', "%{$v}%")
                )),
                AllowedFilter::callback('semester_id',    fn ($q, $v) => null),
                AllowedFilter::callback('academic_year',  fn ($q, $v) => null),
                AllowedFilter::callback('course_id',      fn ($q, $v) => null),
                AllowedFilter::callback('threshold',      fn ($q, $v) => null),
            )
            ->get();

        $courseId = $filters['course_id'] ?? null;
        $tracking = [];

        foreach ($students as $student) {
            $query = Attendance::where('student_id', $student->id);

            if ($dateFrom && $dateTo) {
                $query->whereBetween('date', [$dateFrom, $dateTo]);
            }

            if ($courseId) {
                $query->whereHas('classSubject.subject', fn ($q) => $q->where('course_id', $courseId));
            }

            $records = $query->get();
            $total   = $records->count();

            if ($total === 0) continue;

            $present = $records->where('status', 'present')->count();
            $absent  = $records->where('status', 'absent')->count();
            $late    = $records->where('status', 'late')->count();
            $excused = $records->where('status', 'excused')->count();
            $rate    = round(($records->whereIn('status', ['present', 'late'])->count() / $total) * 100);

            $tracking[] = [
                'student' => $student,
                'total'   => $total,
                'present' => $present,
                'absent'  => $absent,
                'late'    => $late,
                'excused' => $excused,
                'rate'    => $rate,
                'status'  => $rate >= $threshold ? 'good' : ($rate >= 60 ? 'warning' : 'danger'),
            ];
        }

        usort($tracking, fn ($a, $b) => $a['rate'] - $b['rate']);

        $academicYears = AcademicYear::orderByDesc('start_date')->pluck('name');

        $page    = (int) $request->input('page', 1);
        $perPage = $this->limit();
        $total   = count($tracking);
        $items   = array_slice($tracking, ($page - 1) * $perPage, $perPage);
        $paginatedTracking = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return Inertia::render('StudentTracking/Index', [
            'tracking'      => $paginatedTracking,
            'semesters'     => Semester::orderBy('start_date', 'desc')->get(),
            'academicYears' => $academicYears,
            'courses'       => Course::all(['id', 'name', 'code']),
            'classes'       => SchoolClass::all(['id', 'name']),
            'yearLevels'    => YearLevel::options(),
            'filters'       => $filters,
            'threshold'     => (int) $threshold,
            'summary'       => [
                'totalStudents' => count($tracking),
                'lowAttendance' => count(array_filter($tracking, fn ($t) => $t['rate'] < $threshold)),
                'averageRate'   => count($tracking) > 0 ? round(array_sum(array_column($tracking, 'rate')) / count($tracking)) : 0,
            ],
        ]);
    }

    public function show(Request $request, User $student)
    {
        if ($student->role !== 'student') {
            abort(404);
        }

        $filters    = $request->input('filter', []);
        $semesterId = $filters['semester_id'] ?? null;
        $dateFrom   = null;
        $dateTo     = null;

        if ($semesterId) {
            $semester = Semester::find($semesterId);
            if ($semester) {
                $dateFrom = $semester->start_date->toDateString();
                $dateTo   = $semester->end_date->toDateString();
            }
        }

        $query = Attendance::with(['classSubject.subject.course', 'classSubject.schoolClass'])
            ->where('student_id', $student->id);

        if ($dateFrom && $dateTo) {
            $query->whereBetween('date', [$dateFrom, $dateTo]);
        }

        $records = $query->latest('date')->get();

        $bySubject = $records->groupBy(fn ($r) => $r->classSubject?->subject?->id)->map(function ($subjectRecords) {
            $total       = $subjectRecords->count();
            $subject     = $subjectRecords->first()->classSubject?->subject;
            $schoolClass = $subjectRecords->first()->classSubject?->schoolClass;
            return [
                'subject' => $subject?->name,
                'course'  => $subject?->course?->name,
                'class'   => $schoolClass?->name,
                'total'   => $total,
                'present' => $subjectRecords->where('status', 'present')->count(),
                'absent'  => $subjectRecords->where('status', 'absent')->count(),
                'late'    => $subjectRecords->where('status', 'late')->count(),
                'excused' => $subjectRecords->where('status', 'excused')->count(),
                'rate'    => $total > 0 ? round(($subjectRecords->whereIn('status', ['present', 'late'])->count() / $total) * 100) : 0,
            ];
        })->values();

        $total   = $records->count();
        $overall = [
            'total'   => $total,
            'present' => $records->where('status', 'present')->count(),
            'absent'  => $records->where('status', 'absent')->count(),
            'late'    => $records->where('status', 'late')->count(),
            'excused' => $records->where('status', 'excused')->count(),
            'rate'    => $total > 0 ? round(($records->whereIn('status', ['present', 'late'])->count() / $total) * 100) : 0,
        ];

        $allSemesters  = Semester::all();
        $recentRecords = $records->take(20)->map(function ($r) use ($student, $allSemesters) {
            $recordDate      = $r->date;
            $matchedSemester = $allSemesters->first(fn ($s) => $recordDate >= $s->start_date && $recordDate <= $s->end_date);

            return [
                'id'            => $r->id,
                'date'          => $r->date,
                'student_name'  => $student->name,
                'subject'       => $r->classSubject?->subject?->name,
                'class'         => $r->classSubject?->schoolClass?->name,
                'academic_year' => $r->classSubject?->schoolClass?->academic_year,
                'course'        => $r->classSubject?->subject?->course?->name,
                'semester'      => $matchedSemester?->name,
                'status'        => $r->status,
                'remarks'       => $r->remarks,
            ];
        });

        $semester = $semesterId ? Semester::find($semesterId) : null;

        return Inertia::render('StudentTracking/Show', [
            'student'       => $student->load('enrolledClasses'),
            'bySubject'     => $bySubject,
            'overall'       => $overall,
            'recentRecords' => $recentRecords,
            'semester'      => $semester,
            'semesters'     => Semester::orderBy('start_date', 'desc')->get(),
            'filters'       => $filters,
        ]);
    }
}
