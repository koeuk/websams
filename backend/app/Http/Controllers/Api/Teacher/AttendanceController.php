<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceStatus;
use App\Models\ExcuseRequest;
use App\Models\ClassSubject;
use App\Models\Notification as AppNotification;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class AttendanceController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'class_subject_id'         => 'required|exists:class_subject,id',
            'date'                     => 'required|date',
            'time_slot_id'             => 'required|exists:time_slots,id',
            'attendances'              => 'required|array|min:1',
            'attendances.*.student_id' => 'required|exists:users,id',
            'attendances.*.status'     => ['required', Rule::in(AttendanceStatus::activeCodes())],
            'attendances.*.remarks'    => 'nullable|string',
        ]);

        $classSubject = ClassSubject::with(['subject', 'schoolClass'])
            ->findOrFail($validated['class_subject_id']);

        if ($classSubject->teacher_id !== $request->user()->id) {
            abort(403, 'Unauthorized.');
        }

        if ($holiday = \App\Models\Holiday::covering($validated['date'])) {
            abort(422, 'No classes on ' . $holiday->name . '.');
        }

        if (\App\Models\ScheduleChange::isCancelled($classSubject->id, $validated['date'], $validated['time_slot_id'] ?? null)) {
            abort(422, 'This class is cancelled on that date.');
        }

        DB::beginTransaction();
        try {
            $written = [];
            $locked = 0;
            foreach ($validated['attendances'] as $record) {
                // An approved excuse for this day turns "absent" into "excused"
                if ($record['status'] === 'absent'
                    && ExcuseRequest::covers($record['student_id'], $validated['class_subject_id'], $validated['date'])) {
                    $record['status'] = 'excused';
                }

                $key = [
                    'class_subject_id' => $validated['class_subject_id'],
                    'student_id'       => $record['student_id'],
                    'date'             => $validated['date'],
                    'time_slot_id'     => $validated['time_slot_id'],
                ];
                $existing = Attendance::where($key)->first();

                if ($existing) {
                    if ($existing->isLocked()) {
                        $locked++;
                        continue;
                    }
                    if ($existing->status !== $record['status'] || $existing->remarks !== ($record['remarks'] ?? null)) {
                        $existing->update([
                            'status'     => $record['status'],
                            'remarks'    => $record['remarks'] ?? null,
                            'updated_by' => $request->user()->id,
                        ]);
                        $written[] = $record;
                    }
                    continue;
                }

                Attendance::create($key + [
                    'status'      => $record['status'],
                    'remarks'     => $record['remarks'] ?? null,
                    'method'      => 'manual',
                    'recorded_by' => $request->user()->id,
                ]);
                $written[] = $record;
            }

            // Notify only students whose record was created or changed
            $notifications = [];
            foreach ($written as $record) {
                if (in_array($record['status'], ['absent', 'late'])) {
                    $notifications[] = [
                        'user_id'    => $record['student_id'],
                        'title'      => ucfirst($record['status']) . ' Notice',
                        'message'    => "You were marked as {$record['status']} for {$classSubject->subject->name} ({$classSubject->schoolClass->name}) on {$validated['date']}.",
                        'type'       => $record['status'] === 'absent' ? 'absence' : 'late',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            if ($notifications) {
                // one by one so each can also go out on Telegram
                foreach ($notifications as $notification) {
                    AppNotification::create(\Illuminate\Support\Arr::except($notification, ['created_at', 'updated_at']));
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return response()->json([
            'message' => $locked
                ? "Attendance saved. {$locked} locked record(s) were not changed; ask an administrator to edit them."
                : 'Attendance recorded successfully.',
            'locked'  => $locked,
        ]);
    }

    public function index(Request $request)
    {
        $attendance = QueryBuilder::for(Attendance::class)
            ->allowedFilters(
                AllowedFilter::exact('class_subject_id'),
                AllowedFilter::callback('date_from', fn ($q, $v) => $q->where('date', '>=', $v)),
                AllowedFilter::callback('date_to',   fn ($q, $v) => $q->where('date', '<=', $v)),
                AllowedFilter::exact('status'),
                AllowedFilter::callback('search', fn ($q, $v) => $q->where(fn ($q) => $q
                    ->whereHas('student', fn ($q) => $q->where('name', 'like', "%{$v}%")->orWhere('id_number', 'like', "%{$v}%"))
                    ->orWhereHas('classSubject.schoolClass', fn ($q) => $q->where('name', 'like', "%{$v}%"))
                    ->orWhereHas('classSubject.subject', fn ($q) => $q->where('name', 'like', "%{$v}%")->orWhere('code', 'like', "%{$v}%"))
                    ->orWhere('status', 'like', "%{$v}%")
                )),
            )
            ->allowedSorts('date', 'id')
            ->with(['student', 'classSubject.subject', 'classSubject.schoolClass', 'timeSlot'])
            ->whereHas('classSubject', fn ($q) => $q->where('teacher_id', $request->user()->id))
            ->latest('date')
            ->latest('id')
            ->paginate(20);

        return response()->json($attendance);
    }
}
