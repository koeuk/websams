<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceStatus;
use App\Models\ClassSubject;
use App\Models\Notification as AppNotification;
use App\Models\TimeSlot;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class BulkAttendanceController extends Controller
{
    public function create()
    {
        return Inertia::render('Attendance/BulkCreate', [
            'classSubjects' => ClassSubject::with(['schoolClass', 'subject', 'teacher'])->get(),
            'timeSlots'     => TimeSlot::forSelect()->get(),
        ]);
    }

    public function loadStudents(Request $request)
    {
        $request->validate(['class_subject_id' => 'required|exists:class_subject,id']);

        $classSubject = ClassSubject::findOrFail($request->class_subject_id);
        $students = $classSubject->schoolClass->students()->get(['users.id', 'name', 'email']);

        return response()->json($students);
    }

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

        $classSubject = ClassSubject::with(['subject', 'schoolClass'])->findOrFail($validated['class_subject_id']);

        DB::beginTransaction();
        try {
            foreach ($validated['attendances'] as $record) {
                $row = Attendance::firstOrNew([
                    'class_subject_id' => $validated['class_subject_id'],
                    'student_id'       => $record['student_id'],
                    'date'             => $validated['date'],
                    'time_slot_id'     => $validated['time_slot_id'],
                ]);
                $row->fill(['status' => $record['status'], 'remarks' => $record['remarks'] ?? null]);
                if ($row->exists) {
                    $row->updated_by = auth()->id();
                } else {
                    $row->fill(['method' => 'bulk', 'recorded_by' => auth()->id()]);
                }
                $row->save();
            }

            $notifications = [];
            foreach ($validated['attendances'] as $record) {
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

        return redirect()->route('admin.attendance.index')->with('success', 'Bulk attendance recorded successfully.');
    }
}
