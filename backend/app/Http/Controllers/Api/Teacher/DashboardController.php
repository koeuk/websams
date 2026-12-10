<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Support\AttendanceRate;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClassStudent;
use App\Models\ClassSubject;
use App\Models\Schedule;
use App\Models\ScheduleChange;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $teacherId = $request->user()->id;

        $dayMap = ['Mon' => 'mon', 'Tue' => 'tue', 'Wed' => 'wed', 'Thu' => 'thu', 'Fri' => 'fri', 'Sat' => 'sat', 'Sun' => 'sun'];
        $today = $dayMap[now()->format('D')] ?? null;

        // Schedule can be filtered by a chosen weekday; defaults to today.
        $validDays = array_values($dayMap);
        $selectedDay = $request->query('day');
        if (! in_array($selectedDay, $validDays, true)) {
            $selectedDay = $today;
        }

        $schedule = [];
        if ($selectedDay) {
            $schedule = Schedule::with(['classSubject.schoolClass', 'classSubject.subject', 'timeSlot'])
                ->whereHas('classSubject', fn ($q) => $q->where('teacher_id', $teacherId))
                ->where('day_of_week', $selectedDay)
                ->get()
                ->values();

            // The date of the chosen weekday in the current week, for one-off changes
            $date = now()->startOfWeek(\Carbon\CarbonInterface::MONDAY)->addDays(array_search($selectedDay, $validDays, true))->toDateString();
            $changes = ScheduleChange::with(['classSubject.schoolClass', 'classSubject.subject', 'timeSlot'])
                ->whereHas('classSubject', fn ($q) => $q->where('teacher_id', $teacherId))
                ->whereDate('date', $date)
                ->get();

            $schedule = $schedule->map(function ($item) use ($changes) {
                $cancel = $changes->first(fn ($c) => $c->type === 'cancelled'
                    && $c->class_subject_id === $item->class_subject_id
                    && (! $c->time_slot_id || $c->time_slot_id === $item->time_slot_id));
                $item->setAttribute('cancellation', $cancel ? ['id' => $cancel->id, 'reason' => $cancel->reason] : null);

                return $item;
            });

            foreach ($changes->where('type', 'makeup') as $makeup) {
                $schedule->push([
                    'id'               => 'makeup-' . $makeup->id,
                    'makeup_id'        => $makeup->id,
                    'is_makeup'        => true,
                    'class_subject_id' => $makeup->class_subject_id,
                    'time_slot_id'     => $makeup->time_slot_id,
                    'class_subject'    => $makeup->classSubject,
                    'time_slot'        => $makeup->timeSlot,
                    'room'             => $makeup->room,
                    'reason'           => $makeup->reason,
                ]);
            }

            $schedule = $schedule
                ->sortBy(fn ($s) => is_array($s) ? $s['time_slot']?->start_time : $s->timeSlot?->start_time)
                ->values();
        }

        // Stats
        $myClasses = ClassSubject::where('teacher_id', $teacherId)->get();
        $classIds = $myClasses->pluck('school_class_id')->unique();
        $totalStudents = ClassStudent::active()->whereIn('school_class_id', $classIds)->distinct('student_id')->count('student_id');

        $todayDate = now()->toDateString();
        $todayTotal = Attendance::whereIn('class_subject_id', $myClasses->pluck('id'))
            ->where('date', $todayDate)->count();
        $todayPresent = Attendance::whereIn('class_subject_id', $myClasses->pluck('id'))
            ->where('date', $todayDate)->whereIn('status', AttendanceRate::attendedCodes())->count();

        return response()->json([
            'today' => $today,
            'selectedDay' => $selectedDay,
            'selectedDate' => $selectedDay ? now()->startOfWeek(\Carbon\CarbonInterface::MONDAY)->addDays(array_search($selectedDay, $validDays, true))->toDateString() : null,
            'schedule' => $schedule,
            'stats' => [
                'totalClasses' => $myClasses->count(),
                'totalStudents' => $totalStudents,
                'todayAttendance' => $todayTotal > 0 ? round(($todayPresent / $todayTotal) * 100) : 0,
            ],
        ]);
    }
}
