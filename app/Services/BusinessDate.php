<?php

namespace App\Services;

class BusinessDate
{
    public const SESSION_KEY = 'business_date';

    public static function get(): string
    {
        $date = session(self::SESSION_KEY);

        return is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            ? $date
            : now()->toDateString();
    }

    public static function set(string $date): void
    {
        session([self::SESSION_KEY => $date]);
    }
}
