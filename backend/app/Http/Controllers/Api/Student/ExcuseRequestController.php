<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClassSubject;
use App\Models\ExcuseRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class ExcuseRequestController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(
            QueryBuilder::for(ExcuseRequest::class)
                ->allowedFilters(
                    AllowedFilter::exact('status'),
                    AllowedFilter::callback('search', fn ($q, $v) => $q->where(fn ($q) => $q
                        ->where('reason', 'like', "%{$v}%")
                        ->orWhere('status', 'like', "%{$v}%")
                        ->orWhere('reviewer_note', 'like', "%{$v}%")
                        ->orWhereHas('attendance.classSubject.schoolClass', fn ($q) => $q->where('name', 'like', "%{$v}%"))
                        ->orWhereHas('attendance.classSubject.subject', fn ($q) => $q->where('name', 'like', "%{$v}%"))
                    )),
                )
                ->with(['attendance.classSubject.schoolClass', 'attendance.classSubject.subject', 'classSubject.schoolClass', 'classSubject.subject'])
                ->where('student_id', $request->user()->id)
                ->latest()->paginate(20)
        );
    }

    /** The student's current class-subjects, for choosing a class when requesting in advance. */
    public function classSubjects(Request $request)
    {
        $classIds = $request->user()->enrolledClasses()->pluck('school_classes.id');

        return response()->json(
            ClassSubject::with(['schoolClass:id,name', 'subject:id,name,code'])
                ->whereIn('school_class_id', $classIds)
                ->get()
                ->map(fn ($cs) => [
                    'id'           => $cs->id,
                    'class_name'   => $cs->schoolClass?->name,
                    'subject_name' => $cs->subject?->name,
                ])
        );
    }

    /**
     * Two kinds of request:
     *  - for an existing absence/late record (attendance_id), or
     *  - in advance, for a class and a date range (class_subject_id + date_from/date_to).
     */
    public function store(Request $request)
    {
        $student = $request->user();

        $data = $request->validate([
            'attendance_id'    => 'nullable|required_without:class_subject_id|exists:attendances,id',
            'class_subject_id' => 'nullable|required_without:attendance_id|exists:class_subject,id',
            'date_from'        => 'nullable|required_with:class_subject_id|date',
            'date_to'          => 'nullable|date|after_or_equal:date_from',
            'type'             => ['nullable', Rule::in(ExcuseRequest::TYPES)],
            'reason'           => 'required|string|max:1000',
            'attachment'       => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        if (!empty($data['attendance_id'])) {
            $attendance = Attendance::findOrFail($data['attendance_id']);
            if ($attendance->student_id !== $student->id) abort(403);

            if (ExcuseRequest::where('attendance_id', $attendance->id)->exists()) {
                return response()->json(['message' => 'An excuse request already exists for this attendance record.'], 422);
            }

            $fields = [
                'attendance_id'    => $attendance->id,
                'class_subject_id' => $attendance->class_subject_id,
                'date_from'        => $attendance->date,
                'date_to'          => $attendance->date,
            ];
        } else {
            $enrolled = $student->enrolledClasses()
                ->whereHas('subjects', fn ($q) => $q->whereKey($data['class_subject_id']))
                ->exists();
            if (!$enrolled) {
                return response()->json(['message' => 'You are not enrolled in this class.'], 403);
            }

            $fields = [
                'class_subject_id' => $data['class_subject_id'],
                'date_from'        => $data['date_from'],
                'date_to'          => $data['date_to'] ?? $data['date_from'],
            ];
        }

        $excuse = ExcuseRequest::create($fields + [
            'student_id'      => $student->id,
            'type'            => $data['type'] ?? 'other',
            'reason'          => $data['reason'],
            'attachment_path' => $request->file('attachment')?->store('excuse-attachments', 'public'),
        ]);

        return response()->json($excuse, 201);
    }
}
