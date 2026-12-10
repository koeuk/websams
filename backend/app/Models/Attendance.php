<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Attendance extends Model
{
    use Auditable;

    /** Student/class-subject pairs waiting for an alert check after the current transaction. */
    private static array $pendingAlertChecks = [];

    protected static function booted(): void
    {
        $queue = function (self $attendance) {
            if (app()->runningInConsole() && ! app()->runningUnitTests()) {
                return; // seeders/imports: run `attendance:check-alerts` afterwards
            }
            $key = $attendance->student_id . ':' . $attendance->class_subject_id;
            if (isset(self::$pendingAlertChecks[$key])) {
                return; // already queued (bulk marking saves many rows)
            }
            self::$pendingAlertChecks[$key] = true;

            \Illuminate\Support\Facades\DB::afterCommit(function () use ($key, $attendance) {
                unset(self::$pendingAlertChecks[$key]);
                \App\Support\AttendanceAlerts::check($attendance->student_id, $attendance->class_subject_id);
            });
        };

        static::saved($queue);
        static::deleted($queue);
    }

    protected $fillable = [
        'class_subject_id',
        'student_id',
        'date',
        'time_slot_id',
        'status',
        'remarks',
        'recorded_by',
        'updated_by',
        'locked_at',
        'method',
        'check_in_at',
        'minutes_late',
        'qr_session_id',
        'latitude',
        'longitude',
        'ip_address',
        'device_id',
        'user_agent',
    ];

    public const METHODS = ['manual', 'qr', 'token', 'bulk', 'admin'];

    protected function casts(): array
    {
        return [
            'date'        => 'date',
            'check_in_at' => 'datetime',
            'locked_at'   => 'datetime',
            'latitude'    => 'float',
            'longitude'   => 'float',
        ];
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class)->withTrashed();
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id')->withTrashed();
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by')->withTrashed();
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withTrashed();
    }

    public function qrSession(): BelongsTo
    {
        return $this->belongsTo(QrSession::class);
    }

    /**
     * Locked records can only be changed by an admin: either locked explicitly,
     * or older than the "attendance_lock_days" setting (0 = never auto-lock).
     */
    public function isLocked(): bool
    {
        if ($this->locked_at) {
            return true;
        }

        $days = (int) Setting::get('attendance_lock_days', 0);

        return $days > 0 && $this->date && $this->date->lt(now()->startOfDay()->subDays($days));
    }

    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class)->withTrashed();
    }

    public function excuseRequest(): HasOne
    {
        return $this->hasOne(ExcuseRequest::class);
    }

    public function auditLabel(): ?string
    {
        return trim(($this->student?->name ?? '#' . $this->student_id) . ' · ' . $this->date?->format('Y-m-d'));
    }

    public function auditAction(string $event, array $old, array $new): string
    {
        // Only the lock changed → record it as locked / unlocked
        if ($event === 'updated' && array_key_exists('locked_at', $new) && ! array_diff(array_keys($new), ['locked_at', 'updated_by'])) {
            return $this->locked_at ? 'locked' : 'unlocked';
        }

        return $event;
    }
}
