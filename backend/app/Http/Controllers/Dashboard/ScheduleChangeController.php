<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\ScheduleChange;
use App\Models\TimeSlot;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ScheduleChangeController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->input('filter', []);

        return Inertia::render('ScheduleChanges/Index', [
            'changes' => ScheduleChange::with(['classSubject.subject', 'classSubject.schoolClass', 'classSubject.teacher:id,name', 'timeSlot', 'creator:id,name'])
                ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
                ->when(($filters['when'] ?? 'upcoming') === 'upcoming', fn ($q) => $q->whereDate('date', '>=', today()))
                ->when(($filters['when'] ?? null) === 'past', fn ($q) => $q->whereDate('date', '<', today()))
                ->orderBy('date', ($filters['when'] ?? 'upcoming') === 'past' ? 'desc' : 'asc')
                ->paginate($this->limit())
                ->withQueryString(),
            'filters'        => $filters,
            'classSubjects'  => ClassSubject::with(['subject:id,name,code', 'schoolClass:id,name'])->get()
                ->map(fn ($cs) => ['value' => $cs->id, 'label' => trim(($cs->schoolClass?->name ?? '') . ' · ' . ($cs->subject?->name ?? ''), ' ·')])
                ->sortBy('label')->values(),
            'timeSlots'      => TimeSlot::forSelect()->get(['id', 'name', 'start_time', 'end_time']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'class_subject_id' => 'required|exists:class_subject,id',
            'date'             => 'required|date',
            'time_slot_id'     => 'nullable|required_if:type,makeup|exists:time_slots,id',
            'type'             => ['required', Rule::in(ScheduleChange::TYPES)],
            'room'             => 'nullable|string|max:50',
            'reason'           => 'nullable|string|max:500',
        ]);

        $exists = ScheduleChange::where('class_subject_id', $data['class_subject_id'])->whereDate('date', $data['date'])
            ->where('time_slot_id', $data['time_slot_id'] ?? null)->where('type', $data['type'])->exists();
        if ($exists) {
            return back()->with('error', 'This change is already on the schedule.');
        }

        $change = ScheduleChange::create($data + ['created_by' => $request->user()->id]);
        $change->notifyStudents();

        return back()->with('success', $data['type'] === 'cancelled' ? 'Class cancelled. Students were notified.' : 'Make-up class added. Students were notified.');
    }

    public function destroy(ScheduleChange $scheduleChange)
    {
        $scheduleChange->delete();

        return back()->with('success', 'Schedule change removed.');
    }
}
