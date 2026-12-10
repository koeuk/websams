<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class ExcuseRequest extends Model
{
    use Auditable;

    protected $fillable = [
        'student_id', 'attendance_id', 'reason',
        'class_subject_id', 'type', 'date_from', 'date_to', 'attachment_path',
        'status', 'reviewed_by', 'reviewed_at', 'reviewer_note',
    ];

    protected $casts = ['reviewed_at' => 'datetime', 'date_from' => 'date', 'date_to' => 'date'];

    public const TYPES = ['sick', 'family', 'official', 'other'];

    /** A request for an existing record inherits its class and date. */
    protected static function booted(): void
    {
        static::creating(function (self $excuse) {
            if ($excuse->attendance_id && (!$excuse->class_subject_id || !$excuse->date_from)) {
                $attendance = Attendance::find($excuse->attendance_id);
                $excuse->class_subject_id ??= $attendance?->class_subject_id;
                $excuse->date_from ??= $attendance?->date;
                $excuse->date_to ??= $attendance?->date;
            }
        });
    }

    /** Is there an approved excuse covering this student, class and date? */
    public static function covers(int $studentId, int $classSubjectId, string $date): bool
    {
        return static::where('student_id', $studentId)
            ->where('class_subject_id', $classSubjectId)
            ->where('status', 'approved')
            ->whereDate('date_from', '<=', $date)
            ->whereDate('date_to', '>=', $date)
            ->exists();
    }

    protected $appends = ['attachment_url'];

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->attachment_path) : null;
    }

    public function student()    { return $this->belongsTo(User::class, 'student_id')->withTrashed(); }
    public function attendance() { return $this->belongsTo(Attendance::class); }
    public function classSubject() { return $this->belongsTo(ClassSubject::class)->withTrashed(); }
    public function reviewer()   { return $this->belongsTo(User::class, 'reviewed_by')->withTrashed(); }

    public function auditLabel(): ?string
    {
        return trim(($this->student?->name ?? '#' . $this->student_id) . ' · ' . $this->date_from?->format('Y-m-d'));
    }

    public function auditAction(string $event, array $old, array $new): string
    {
        return $event === 'updated' && in_array($new['status'] ?? null, ['approved', 'rejected'], true) ? $new['status'] : $event;
    }
}
