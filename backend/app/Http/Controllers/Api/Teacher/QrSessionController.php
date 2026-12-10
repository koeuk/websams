<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\QrSession;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class QrSessionController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'class_subject_id' => 'required|exists:class_subject,id',
            'time_slot_id'     => 'nullable|exists:time_slots,id',
            'date'             => 'required|date',
            'duration_minutes'   => 'nullable|integer|min:5|max:1440',
            'rotate_seconds'     => 'nullable|integer|in:0,15,30,60,120',
            'latitude'           => 'nullable|required_with:radius_m|numeric|between:-90,90',
            'longitude'          => 'nullable|required_with:radius_m|numeric|between:-180,180',
            'radius_m'           => 'nullable|integer|min:10|max:5000',
            'late_after_minutes' => 'nullable|integer|min:0|max:240',
        ]);

        $teacherId = $request->user()->id;
        $cs = ClassSubject::findOrFail($data['class_subject_id']);
        if ($cs->teacher_id !== $teacherId) abort(403);

        if ($holiday = \App\Models\Holiday::covering($data['date'])) {
            abort(422, 'No classes on ' . $holiday->name . '.');
        }

        if (\App\Models\ScheduleChange::isCancelled($cs->id, $data['date'], $data['time_slot_id'] ?? null)) {
            abort(422, 'This class is cancelled on that date.');
        }

        QrSession::where('class_subject_id', $cs->id)
            ->where('date', $data['date'])
            ->where('is_active', true)
            ->update(['is_active' => false, 'closed_at' => now()]);

        $rotate = (int) ($data['rotate_seconds'] ?? 0);
        $duration = $data['duration_minutes'] ?? (int) Setting::get('token_expiry_minutes', 15);

        $session = QrSession::create([
            'class_subject_id' => $cs->id,
            'teacher_id'       => $teacherId,
            'time_slot_id'     => $data['time_slot_id'] ?? null,
            'token'            => QrSession::generateToken(),
            'date'             => $data['date'],
            'expires_at'       => now()->addMinutes($duration),
            'is_active'        => true,
            'rotate_seconds'   => $rotate,
            'secret'           => $rotate > 0 ? Str::random(40) : null,
            'latitude'         => $data['latitude'] ?? null,
            'longitude'        => $data['longitude'] ?? null,
            'radius_m'         => $data['radius_m'] ?? null,
            'late_after_minutes' => $data['late_after_minutes'] ?? null,
        ]);

        return response()->json($this->present($session));
    }

    /** Current code for a session; the teacher screen polls this when the code rotates. */
    public function code(Request $request, QrSession $qrSession)
    {
        if ($qrSession->teacher_id !== $request->user()->id) abort(403);

        return response()->json($this->present($qrSession));
    }

    private function present(QrSession $session): array
    {
        return $session->toArray() + [
            'code'              => $session->codeAt(),
            'seconds_remaining' => $session->secondsUntilRotation(),
            'is_open'           => $session->is_active && $session->expires_at->isFuture(),
        ];
    }

    public function deactivate(Request $request, QrSession $qrSession)
    {
        if ($qrSession->teacher_id !== $request->user()->id) abort(403);
        $qrSession->update(['is_active' => false, 'closed_at' => now()]);
        return response()->json(['message' => 'QR session deactivated.']);
    }
}
