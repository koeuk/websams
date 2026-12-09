<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceStatus;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AttendanceStatusController extends Controller
{
    public const COLORS = ['emerald', 'amber', 'rose', 'sky', 'violet', 'orange', 'teal', 'slate'];

    public function index()
    {
        $usage = Attendance::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('AttendanceStatuses/Index', [
            'statuses' => AttendanceStatus::orderBy('sort_order')->get()->map(fn (AttendanceStatus $s) => $s->toArray() + [
                'name_translations' => $s->getTranslations('name'),
                'records'           => (int) ($usage[$s->code] ?? 0),
            ]),
            'colors' => self::COLORS,
        ]);
    }

    public function store(Request $request)
    {
        AttendanceStatus::create($this->validated($request) + ['is_system' => false]);

        return back()->with('success', 'Status created.');
    }

    public function update(Request $request, AttendanceStatus $attendanceStatus)
    {
        $data = $this->validated($request, $attendanceStatus);

        // Core statuses keep their code and stay active: the app depends on them
        if ($attendanceStatus->is_system) {
            unset($data['code']);
            $data['is_active'] = true;
        }

        $attendanceStatus->update($data);

        return back()->with('success', 'Status updated.');
    }

    public function destroy(AttendanceStatus $attendanceStatus)
    {
        if ($attendanceStatus->is_system) {
            return back()->with('error', 'Core statuses cannot be deleted.');
        }
        if (Attendance::where('status', $attendanceStatus->code)->exists()) {
            return back()->with('error', 'This status is used by attendance records. Deactivate it instead.');
        }

        $attendanceStatus->delete();

        return back()->with('success', 'Status deleted.');
    }

    private function validated(Request $request, ?AttendanceStatus $status = null): array
    {
        return $request->validate([
            'code'            => ['required', 'string', 'max:20', 'regex:/^[a-z][a-z0-9_]*$/', Rule::unique('attendance_statuses', 'code')->ignore($status?->id)],
            'name'            => 'required|array',
            'name.en'         => 'required|string|max:50',
            'name.km'         => 'nullable|string|max:50',
            'name.zh'         => 'nullable|string|max:50',
            'color'           => ['required', Rule::in(self::COLORS)],
            'weight'          => 'required|numeric|between:0,1',
            'counts_in_total' => 'boolean',
            'is_active'       => 'boolean',
            'sort_order'      => 'nullable|integer|min:0|max:999',
        ]);
    }
}
