<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\SerializesCurrentLocale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

class Holiday extends Model
{
    use Auditable, HasTranslations, SerializesCurrentLocale;

    public const TYPES = ['public', 'school', 'exam', 'other'];

    protected $fillable = ['name', 'start_date', 'end_date', 'type'];

    public array $translatable = ['name'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    /** The holiday covering a date, if any. */
    public static function covering($date): ?self
    {
        $date = Carbon::parse($date)->toDateString();

        return static::whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date)->first();
    }
}
