<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $fillable = ['user_id', 'title', 'message', 'type', 'data', 'link_url', 'is_read', 'read_at'];

    /** Keep read_at in step with is_read. */
    protected static function booted(): void
    {
        static::saving(function (self $n) {
            if ($n->isDirty('is_read')) {
                $n->read_at = $n->is_read ? ($n->read_at ?? now()) : null;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'read_at' => 'datetime',
            'data'    => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
