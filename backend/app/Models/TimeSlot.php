<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\SerializesCurrentLocale;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class TimeSlot extends Model
{
    use Auditable, HasTranslations, SerializesCurrentLocale, SoftDeletes;

    protected $fillable = ['name', 'start_time', 'end_time', 'type', 'sort_order', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    /** Active slots in display order, for pickers. */
    public function scopeForSelect($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('start_time');
    }

    public array $translatable = ['name'];
}
