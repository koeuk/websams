<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class QrSession extends Model
{
    use Auditable;

    protected $fillable = [
        'class_subject_id', 'teacher_id', 'time_slot_id',
        'token', 'date', 'expires_at', 'is_active', 'closed_at',
        'rotate_seconds', 'secret',
        'latitude', 'longitude', 'radius_m',
        'late_after_minutes',
    ];

    protected $hidden = ['secret'];

    protected $casts = [
        'expires_at'         => 'datetime',
        'closed_at'          => 'datetime',
        'is_active'          => 'boolean',
        'date'               => 'date',
        'rotate_seconds'     => 'integer',
        'radius_m'           => 'integer',
        'late_after_minutes' => 'integer',
        'latitude'           => 'float',
        'longitude'          => 'float',
    ];

    public function classSubject() { return $this->belongsTo(ClassSubject::class); }
    public function teacher()      { return $this->belongsTo(User::class, 'teacher_id')->withTrashed(); }
    public function timeSlot()     { return $this->belongsTo(TimeSlot::class)->withTrashed(); }

    /** A short, easy-to-type code (no 0/O or 1/I), unique among sessions. */
    public static function generateToken(int $length = 8): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $token = '';
            for ($i = 0; $i < $length; $i++) {
                $token .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::where('token', $token)->exists());

        return $token;
    }

    public function scopeOpen($query)
    {
        return $query->where('is_active', true)->where('expires_at', '>', now());
    }

    public function isRotating(): bool
    {
        return $this->rotate_seconds > 0 && $this->secret;
    }

    /** The 6-character code for a time window (current window by default). */
    public function codeAt(?int $window = null): string
    {
        if (!$this->isRotating()) {
            return $this->token;
        }

        $window ??= intdiv(now()->timestamp, $this->rotate_seconds);
        $hash = strtoupper(hash_hmac('sha256', $this->id.':'.$window, $this->secret));

        // Unambiguous characters only (no 0/O, 1/I)
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        foreach (str_split(substr($hash, 0, 12), 2) as $pair) {
            $code .= $alphabet[hexdec($pair) % strlen($alphabet)];
        }

        return $code;
    }

    /** Seconds until the current rotating code changes (null when static). */
    public function secondsUntilRotation(): ?int
    {
        if (!$this->isRotating()) {
            return null;
        }

        return $this->rotate_seconds - (now()->timestamp % $this->rotate_seconds);
    }

    /**
     * Does the submitted code match? Rotating codes also accept the previous
     * window, so a student who scanned just before the change is not rejected.
     */
    public function accepts(string $code): bool
    {
        $code = strtoupper(trim($code));

        if (!$this->isRotating()) {
            return hash_equals(strtoupper($this->token), $code);
        }

        $window = intdiv(now()->timestamp, $this->rotate_seconds);

        return hash_equals($this->codeAt($window), $code)
            || hash_equals($this->codeAt($window - 1), $code);
    }

    public function requiresLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null && $this->radius_m;
    }

    /** Great-circle distance in metres from the session point. */
    public function distanceTo(float $lat, float $lng): float
    {
        $r = 6371000;
        $dLat = deg2rad($lat - $this->latitude);
        $dLng = deg2rad($lng - $this->longitude);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($this->latitude)) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /** When the class starts (date + time slot start), if known. */
    public function startsAt(): ?Carbon
    {
        if (!$this->timeSlot?->start_time) {
            return null;
        }

        return Carbon::parse($this->date->toDateString().' '.$this->timeSlot->start_time);
    }

    public function auditLabel(): ?string
    {
        $cs = $this->classSubject;

        return trim(($cs?->schoolClass?->name ?? '') . ' · ' . ($cs?->subject?->name ?? ''), ' ·') ?: null;
    }
}
