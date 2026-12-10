<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use Auditable;

    protected $fillable = ['key', 'value'];

    /** Settings whose value must never be shown or logged. */
    public const SECRET_KEYS = ['telegram_bot_token', 'telegram_webhook_secret'];

    protected function auditRedact(array $values): array
    {
        if (in_array($this->key, self::SECRET_KEYS, true) && array_key_exists('value', $values)) {
            $values['value'] = $values['value'] ? '••••••' : null;
        }

        return $values;
    }

    public static function get(string $key, $default = null)
    {
        $setting = static::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    public static function set(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
