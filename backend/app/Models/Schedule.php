<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Schedule extends Model
{
    use Auditable;

    protected $fillable = ['class_subject_id', 'time_slot_id', 'day_of_week', 'room', 'effective_from', 'effective_to', 'is_active'];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_to'   => 'date',
            'is_active'      => 'boolean',
        ];
    }

    /** Schedules that apply on the given date (active and inside their effective range). */
    public function scopeEffectiveOn(Builder $query, $date): Builder
    {
        $date = \Illuminate\Support\Carbon::parse($date)->toDateString();

        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhereDate('effective_from', '<=', $date))
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date));
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class);
    }

    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    public function auditLabel(): ?string
    {
        $cs = $this->classSubject;

        return trim(($cs?->schoolClass?->name ?? '') . ' · ' . ($cs?->subject?->name ?? ''), ' ·') ?: null;
    }
}
