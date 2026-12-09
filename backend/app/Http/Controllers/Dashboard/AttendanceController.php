<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClassSubject;
use App\Models\Course;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TimeSlot;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $attendance = $this->filteredQuery()
            ->latest('date')
            ->latest('id')
            ->paginate($this->limit())
            ->withQueryString();

        $courseId = $request->input('filter.course_id');
        $subjectsQuery = Subject::query();
        if ($courseId) {
            $subjectsQuery->where('course_id', $courseId);
        }

        return Inertia::render('Attendance/Index', [
            'attendance'    => $attendance,
            'courses'       => Course::all(['id', 'name', 'code']),
            'classes'       => SchoolClass::all(['id', 'name']),
            'subjects'      => $subjectsQuery->get(['id', 'name', 'code']),
            'timeSlots'     => TimeSlot::all(),
            'statuses'      => AttendanceStatus::options(),
            'filters'       => $request->input('filter', []),
            // Dropdown data for the inline create/edit modal (AttendanceForm)
            'classSubjects' => ClassSubject::with(['schoolClass', 'subject', 'teacher'])->get(),
            'students'      => User::where('role', 'student')->get(['id', 'name', 'email']),
        ]);
    }

    /**
     * Attendance query with the same filters as the index page.
     */
    private function filteredQuery()
    {
        return QueryBuilder::for(Attendance::class)
            ->allowedFilters(
                AllowedFilter::callback('course_id',  fn ($q, $v) => $q->whereHas('classSubject.subject', fn ($q) => $q->where('course_id', $v))),
                AllowedFilter::callback('class_id',   fn ($q, $v) => $q->whereHas('classSubject', fn ($q) => $q->where('school_class_id', $v))),
                AllowedFilter::callback('subject_id', fn ($q, $v) => $q->whereHas('classSubject', fn ($q) => $q->where('subject_id', $v))),
                AllowedFilter::callback('search', fn ($q, $v) => $q->whereHas('student', fn ($q) => $q
                    ->where('name', 'like', "%{$v}%")
                    ->orWhere('email', 'like', "%{$v}%")
                    ->orWhere('id_number', 'like', "%{$v}%")
                )),
                AllowedFilter::exact('status'),
                AllowedFilter::callback('date_from',  fn ($q, $v) => $q->where('date', '>=', $v)),
                AllowedFilter::callback('date_to',    fn ($q, $v) => $q->where('date', '<=', $v)),
            )
            ->with(['student', 'classSubject.subject.course', 'classSubject.schoolClass', 'recorder', 'timeSlot']);
    }

    public function export(Request $request)
    {
        $format = $request->input('format', 'csv');
        abort_unless(in_array($format, ['csv', 'pdf']), 404);

        $records = $this->filteredQuery()->latest('date')->latest('id')->get();
        $filename = 'attendance-'.now()->format('Y-m-d');
        $status = fn ($r) => $r->status instanceof \BackedEnum ? $r->status->value : $r->status;

        if ($format === 'pdf') {
            return Pdf::loadView('exports.attendance', [
                'records' => $records,
                'filters' => $request->input('filter', []),
                'status'  => $status,
            ])->setPaper('a4', 'landscape')->download($filename.'.pdf');
        }

        return response()->streamDownload(function () use ($records, $status) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Khmer text correctly
            fputcsv($out, ['Date', 'Time Slot', 'Student ID', 'Student', 'Course', 'Class', 'Subject', 'Status', 'Recorded By', 'Remarks']);
            foreach ($records as $r) {
                fputcsv($out, [
                    $r->date?->format('Y-m-d') ?? $r->date,
                    $r->timeSlot?->name,
                    $r->student?->id_number,
                    $r->student?->name,
                    $r->classSubject?->subject?->course?->name,
                    $r->classSubject?->schoolClass?->name,
                    $r->classSubject?->subject?->name,
                    $status($r),
                    $r->recorder?->name,
                    $r->remarks,
                ]);
            }
            fclose($out);
        }, $filename.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create()
    {
        return Inertia::render('Attendance/Create', [
            'classSubjects' => ClassSubject::with(['schoolClass', 'subject', 'teacher'])->get(),
            'students'      => User::where('role', 'student')->get(['id', 'name', 'email']),
            'timeSlots'     => TimeSlot::forSelect()->get(),
            'statuses'      => AttendanceStatus::options(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'class_subject_id' => 'required|exists:class_subject,id',
            'student_id' => 'required|exists:users,id',
            'date' => 'required|date',
            'time_slot_id' => 'required|exists:time_slots,id',
            'status' => ['required', Rule::in(AttendanceStatus::activeCodes())],
            'remarks' => 'nullable|string',
        ]);

        $record = Attendance::firstOrNew([
            'class_subject_id' => $validated['class_subject_id'],
            'student_id'       => $validated['student_id'],
            'date'             => $validated['date'],
            'time_slot_id'     => $validated['time_slot_id'],
        ]);
        $record->fill(['status' => $validated['status'], 'remarks' => $validated['remarks']]);
        if ($record->exists) {
            $record->updated_by = auth()->id();
        } else {
            $record->fill(['method' => 'admin', 'recorded_by' => auth()->id()]);
        }
        $record->save();

        return redirect()->route('admin.attendance.index')->with('success', 'Attendance recorded successfully.');
    }

    public function show(Attendance $attendance)
    {
        $attendance->load(['student', 'classSubject.subject.course', 'classSubject.schoolClass', 'recorder', 'updater', 'timeSlot', 'qrSession']);

        return Inertia::render('Attendance/Show', [
            'record' => $attendance->setAttribute('is_locked', $attendance->isLocked()),
        ]);
    }

    public function edit(Attendance $attendance)
    {
        $attendance->load(['student', 'classSubject.subject', 'classSubject.schoolClass', 'timeSlot']);

        return Inertia::render('Attendance/Edit', [
            'record'        => $attendance,
            'classSubjects' => ClassSubject::with(['schoolClass', 'subject', 'teacher'])->get(),
            'students'      => User::where('role', 'student')->get(['id', 'name', 'email']),
            'timeSlots'     => TimeSlot::all(),
            'statuses'      => AttendanceStatus::options(),
        ]);
    }

    public function update(Request $request, Attendance $attendance)
    {
        $validated = $request->validate([
            'class_subject_id' => 'required|exists:class_subject,id',
            'student_id' => 'required|exists:users,id',
            'date' => 'required|date',
            'time_slot_id' => 'required|exists:time_slots,id',
            'status' => ['required', Rule::in(AttendanceStatus::activeCodes())],
            'remarks' => 'nullable|string',
            'locked'  => 'sometimes|boolean',
        ]);

        // Admins may edit locked records, and can lock / unlock them
        if (array_key_exists('locked', $validated)) {
            $validated['locked_at'] = $validated['locked'] ? ($attendance->locked_at ?? now()) : null;
            unset($validated['locked']);
        }
        $validated['updated_by'] = auth()->id();
        $attendance->update($validated);

        return redirect()->route('admin.attendance.index')->with('success', 'Attendance updated successfully.');
    }

    /** Lock or unlock a record against teacher edits. */
    public function lock(Attendance $attendance)
    {
        $attendance->update([
            'locked_at'  => $attendance->locked_at ? null : now(),
            'updated_by' => auth()->id(),
        ]);

        return back()->with('success', $attendance->locked_at ? 'Record locked.' : 'Record unlocked.');
    }

    public function destroy(Attendance $attendance)
    {
        $attendance->delete();

        return redirect()->route('admin.attendance.index')->with('success', 'Attendance deleted successfully.');
    }
}
