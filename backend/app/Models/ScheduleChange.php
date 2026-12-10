<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class ScheduleChange extends Model
{
    use Auditable;

    public const TYPES = ['cancelled', 'makeup'];

    protected $fillable = ['class_subject_id', 'date', 'time_slot_id', 'type', 'room', 'reason', 'created_by'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class)->withTrashed();
    }

    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function scopeUpcoming(Builder $query, int $days = 14): Builder
    {
        return $query->whereDate('date', '>=', today())->whereDate('date', '<=', today()->addDays($days));
    }

    /** Is this class-subject's session on that date (and slot, when given) cancelled? */
    public static function isCancelled(int $classSubjectId, $date, ?int $timeSlotId = null): bool
    {
        return static::where('class_subject_id', $classSubjectId)
            ->where('type', 'cancelled')
            ->whereDate('date', Carbon::parse($date)->toDateString())
            ->when($timeSlotId, fn ($q) => $q->where(fn ($q) => $q->where('time_slot_id', $timeSlotId)->orWhereNull('time_slot_id')))
            ->exists();
    }

    public function auditLabel(): ?string
    {
        $cs = $this->classSubject;

        return trim(($cs?->subject?->name ?? '') . ' · ' . ($cs?->schoolClass?->name ?? '') . ' · ' . $this->date?->format('Y-m-d'), ' ·');
    }

    /** Tell every active student of the class about the change. */
    public function notifyStudents(): void
    {
        $cs = $this->classSubject()->with(['subject', 'schoolClass.students'])->first();
        if (! $cs) {
            return;
        }

        $subject = $cs->subject?->name;
        $when = $this->date->format('D, d M Y') . ($this->timeSlot ? ' (' . $this->timeSlot->name . ')' : '');
        [$title, $message] = $this->type === 'cancelled'
            ? ['Class cancelled', "{$subject} on {$when} is cancelled." . ($this->reason ? " Reason: {$this->reason}" : '')]
            : ['Make-up class', "Make-up class for {$subject} on {$when}" . ($this->room ? " in {$this->room}" : '') . '.' . ($this->reason ? " {$this->reason}" : '')];

        foreach ($cs->schoolClass?->students ?? [] as $student) {
            Notification::create([
                'user_id'  => $student->id,
                'title'    => $title,
                'message'  => $message,
                'type'     => 'schedule_' . $this->type,
                'data'     => ['schedule_change_id' => $this->id, 'class_subject_id' => $cs->id, 'date' => $this->date->toDateString()],
                'link_url' => '/',
                'is_read'  => false,
            ]);
        }
    }
}
