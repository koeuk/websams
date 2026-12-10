<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceAlert extends Model
{
    public const LEVELS = ['good' => 0, 'warning' => 1, 'at_risk' => 2];

    protected $fillable = ['student_id', 'class_subject_id', 'level', 'rate', 'notified_at'];

    protected function casts(): array
    {
        return ['notified_at' => 'datetime', 'rate' => 'integer'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id')->withTrashed();
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class)->withTrashed();
    }
}
