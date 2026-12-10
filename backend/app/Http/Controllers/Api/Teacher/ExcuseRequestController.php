<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ExcuseRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class ExcuseRequestController extends Controller
{
    public function index(Request $request)
    {
        $teacherId = $request->user()->id;

        $excuseRequests = QueryBuilder::for(ExcuseRequest::class)
            ->allowedFilters(
                AllowedFilter::exact('status'),
                AllowedFilter::callback('search', fn ($q, $v) => $q->where(fn ($q) => $q
                    ->where('reason', 'like', "%{$v}%")
                    ->orWhereHas('student', fn ($q) => $q->where('name', 'like', "%{$v}%")->orWhere('id_number', 'like', "%{$v}%"))
                    ->orWhereHas('attendance.classSubject.schoolClass', fn ($q) => $q->where('name', 'like', "%{$v}%"))
                    ->orWhereHas('attendance.classSubject.subject', fn ($q) => $q->where('name', 'like', "%{$v}%"))
                )),
            )
            ->with(['student', 'attendance.classSubject.schoolClass', 'attendance.classSubject.subject', 'classSubject.schoolClass', 'classSubject.subject'])
            ->whereHas('classSubject', fn ($q) => $q->where('teacher_id', $teacherId))
            ->latest()
            ->paginate(20);

        return response()->json($excuseRequests);
    }

    public function review(Request $request, ExcuseRequest $excuseRequest)
    {
        $teacherId = $request->user()->id;
        $excuseRequest->load('classSubject');

        if ($excuseRequest->classSubject?->teacher_id !== $teacherId) {
            abort(403);
        }

        $data = $request->validate([
            'status'        => 'required|in:approved,rejected',
            'reviewer_note' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            $excuseRequest->update([
                'status'        => $data['status'],
                'reviewer_note' => $data['reviewer_note'] ?? null,
                'reviewed_by'   => $teacherId,
                'reviewed_at'   => now(),
            ]);

            if ($data['status'] === 'approved') {
                // Excuse the linked record, or every absence/late in the requested range
                Attendance::where('student_id', $excuseRequest->student_id)
                    ->where('class_subject_id', $excuseRequest->class_subject_id)
                    ->where(fn ($q) => $excuseRequest->attendance_id
                        ? $q->whereKey($excuseRequest->attendance_id)
                        : $q->whereBetween('date', [$excuseRequest->date_from->toDateString(), $excuseRequest->date_to->toDateString()]))
                    ->whereIn('status', ['absent', 'late'])
                    ->get()
                    // one by one so each change lands in the audit log
                    ->each(fn ($attendance) => $attendance->update(['status' => 'excused', 'updated_by' => $teacherId]));
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return response()->json(['message' => 'Excuse request reviewed.', 'request' => $excuseRequest]);
    }
}
