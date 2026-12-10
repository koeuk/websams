<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassStudent extends Model
{
    use Auditable;

    protected $table = 'class_student';

    protected $fillable = ['school_class_id', 'student_id', 'enrolled_at', 'left_at', 'status'];

    protected function casts(): array
    {
        return ['enrolled_at' => 'date', 'left_at' => 'date'];
    }

    public const STATUSES = ['active', 'dropped', 'transferred', 'completed'];

    public function scopeActive($query)
    {
        return $query->where('class_student.status', 'active');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function auditLabel(): ?string
    {
        return trim(($this->student?->name ?? '') . ' → ' . ($this->schoolClass?->name ?? ''), ' →') ?: null;
    }
}
