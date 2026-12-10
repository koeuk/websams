<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\SerializesCurrentLocale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Course extends Model
{
    use Auditable, HasTranslations, SerializesCurrentLocale, SoftDeletes;

    protected $fillable = ['name', 'code', 'description'];

    public array $translatable = ['name', 'description'];

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }
}
