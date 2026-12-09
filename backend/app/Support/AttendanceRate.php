<?php

namespace App\Support;

use App\Models\AttendanceStatus;
use App\Models\Setting;
use Illuminate\Support\Collection;

/**
 * The one place that turns attendance records into counts and a rate.
 *
 * rate = sum(weight of each record) / number of records that count in the total × 100
 *
 * With the default statuses: present and late count fully, absent counts as 0,
 * and excused is left out of the total (an approved excuse does not lower the rate).
 * If "lates_per_absence" is set (e.g. 3), every 3 lates also cost one session.
 */
class AttendanceRate
{
    /**
     * @param  iterable<object|array>  $records  anything with a "status" (models, arrays, query rows)
     * @return array{total:int, counted:int, rate:int, present:int, late:int, absent:int, excused:int, by_status:array<string,int>}
     */
    public static function summarize(iterable $records): array
    {
        $statuses = AttendanceStatus::cached();
        $byStatus = [];
        $counted = 0;
        $points = 0.0;
        $total = 0;

        foreach ($records as $record) {
            $code = is_array($record) ? $record['status'] : $record->status;
            $code = $code instanceof \BackedEnum ? $code->value : (string) $code;
            $total++;
            $byStatus[$code] = ($byStatus[$code] ?? 0) + 1;

            $status = $statuses->get($code);
            if ($status && !$status->counts_in_total) {
                continue;
            }
            $counted++;
            $points += $status?->weight ?? 0;
        }

        // Optional rule: every N lates count as one absence (removes that many late "points")
        $perAbsence = (int) Setting::get('lates_per_absence', 0);
        $lates = $byStatus['late'] ?? 0;
        if ($perAbsence > 0 && $lates >= $perAbsence) {
            $points -= intdiv($lates, $perAbsence) * ($statuses->get('late')?->weight ?? 1);
            $points = max(0, $points);
        }

        return [
            'total'     => $total,
            'counted'   => $counted,
            'rate'      => $counted > 0 ? (int) round($points / $counted * 100) : 0,
            'present'   => $byStatus['present'] ?? 0,
            'late'      => $byStatus['late'] ?? 0,
            'absent'    => $byStatus['absent'] ?? 0,
            'excused'   => $byStatus['excused'] ?? 0,
            'by_status' => $byStatus,
        ];
    }

    public static function rate(iterable $records): int
    {
        return static::summarize($records)['rate'];
    }

    /** Codes that count as "attended" (weight > 0), e.g. for "present today" counters. */
    public static function attendedCodes(): array
    {
        return AttendanceStatus::cached()->filter(fn ($s) => $s->weight > 0)->keys()->all();
    }
}
