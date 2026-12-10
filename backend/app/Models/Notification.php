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
        // Also deliver to Telegram when the user has connected it (after the response is sent)
        static::created(function (self $n) {
            if (! \App\Support\Telegram::enabled()) {
                return;
            }
            $user = $n->user;
            if ($user?->telegram_chat_id) {
                // Runs once the response has gone out (web) or the command finishes (console)
                \Illuminate\Support\Facades\DB::afterCommit(fn () => app()->terminating(fn () => \App\Support\Telegram::sendNotification($user, $n->title, $n->message)));
            }
        });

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
