<?php

// Ajustes de los avisos del administrador: la tabla settings manda; config/admin_messages.php trae los valores de arranque.
namespace App\Services\AdminMessages;

use App\Models\Setting;

final class AdminMessageSettings
{
    public static function int(string $key): int
    {
        $stored = trim((string) Setting::get('admin_messages_' . $key));
        $value  = $stored !== '' && ctype_digit($stored) ? (int) $stored : (int) config("admin_messages.defaults.{$key}");

        return max(1, $value);
    }

    public static function perMinute(): int
    {
        return min(600, self::int('per_minute'));
    }

    public static function subjectMax(): int
    {
        return min(150, self::int('subject_max'));
    }

    public static function bodyMax(): int
    {
        return min(5000, self::int('body_max'));
    }

    /** @param array{per_minute:int,subject_max:int,body_max:int} $values */
    public static function save(array $values): void
    {
        foreach (['per_minute', 'subject_max', 'body_max'] as $k) {
            Setting::updateOrCreate(['key' => 'admin_messages_' . $k], ['value' => (string) (int) $values[$k], 'group' => 'admin_messages']);
        }
    }
}
