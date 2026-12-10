<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\ScheduleChange;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScheduleChangeController extends Controller
{
    public function index(Request $request)
    {
        return ScheduleChange::with(['classSubject.subject', 'classSubject.schoolClass', 'timeSlot'])
            ->whereHas('classSubject', fn ($q) => $q->where('teacher_id', $request->user()->id))
            ->whereDate('date', '>=', today()->subDays(7))
            ->orderBy('date')
            ->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'class_subject_id' => 'required|exists:class_subject,id',
            'date'             => 'required|date|after_or_equal:today',
            'time_slot_id'     => 'nullable|required_if:type,makeup|exists:time_slots,id',
            'type'             => ['required', Rule::in(ScheduleChange::TYPES)],
            'room'             => 'nullable|string|max:50',
            'reason'           => 'nullable|string|max:500',
        ]);

        $cs = ClassSubject::findOrFail($data['class_subject_id']);
        abort_unless($cs->teacher_id === $request->user()->id, 403);

        $exists = ScheduleChange::where('class_subject_id', $cs->id)->whereDate('date', $data['date'])
            ->where('time_slot_id', $data['time_slot_id'] ?? null)->where('type', $data['type'])->exists();
        if ($exists) {
            return response()->json(['message' => 'This change is already on the schedule.'], 422);
        }

        $change = ScheduleChange::create($data + ['created_by' => $request->user()->id]);
        $change->notifyStudents();

        return response()->json($change->load(['classSubject.subject', 'classSubject.schoolClass', 'timeSlot']), 201);
    }

    public function destroy(Request $request, ScheduleChange $scheduleChange)
    {
        abort_unless($scheduleChange->classSubject?->teacher_id === $request->user()->id, 403);
        $scheduleChange->delete();

        return response()->json(['message' => 'Schedule change removed.']);
    }
}
