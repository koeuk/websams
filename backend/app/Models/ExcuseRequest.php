<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExcuseRequest extends Model
{
    protected $fillable = [
        'student_id', 'attendance_id', 'reason',
        'type', 'date_from', 'date_to', 'attachment_path',
        'status', 'reviewed_by', 'reviewed_at', 'reviewer_note',
    ];

    protected $casts = ['reviewed_at' => 'datetime', 'date_from' => 'date', 'date_to' => 'date'];

    public const TYPES = ['sick', 'family', 'official', 'other'];

    protected $appends = ['attachment_url'];

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->attachment_path) : null;
    }

    public function student()    { return $this->belongsTo(User::class, 'student_id')->withTrashed(); }
    public function attendance() { return $this->belongsTo(Attendance::class); }
    public function reviewer()   { return $this->belongsTo(User::class, 'reviewed_by')->withTrashed(); }
}
