<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\SerializesCurrentLocale;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Announcement extends Model
{
    use Auditable, HasTranslations, SerializesCurrentLocale;

    protected $fillable = [
        'author_id', 'title', 'body', 'audience', 'class_id', 'published_at',
        'expires_at', 'is_pinned', 'attachment_path',
    ];

    protected $casts = ['published_at' => 'datetime', 'expires_at' => 'datetime', 'is_pinned' => 'boolean'];

    protected $appends = ['attachment_url'];

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->attachment_path) : null;
    }

    /** Published, not expired, pinned first. */
    public function scopeVisible($query)
    {
        return $query->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByDesc('is_pinned');
    }

    public array $translatable = ['title', 'body'];

    public function author()      { return $this->belongsTo(User::class, 'author_id'); }
    public function schoolClass() { return $this->belongsTo(SchoolClass::class, 'class_id'); }
}
