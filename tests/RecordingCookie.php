<?php

declare(strict_types=1);

namespace Bayfront\Cookies\Tests;

use Bayfront\Cookies\Cookie;

/**
 * Cookie subclass which records cookies instead of sending headers.
 */
class RecordingCookie extends Cookie
{

    /** @var array<int, array{name: string, value: string, options: array{expires: int, path: string, domain: string, secure: bool, httponly: bool, samesite?: 'Lax'|'Strict'|'None', partitioned?: true}}> */
    public static array $sent = [];

    public static bool $result = true;

    public static function reset(): void
    {
        self::$sent = [];
        self::$result = true;
    }

    /**
     * @param array{expires: int, path: string, domain: string, secure: bool, httponly: bool, samesite?: 'Lax'|'Strict'|'None', partitioned?: true} $options
     */
    protected static function sendCookie(string $name, string $value, array $options): bool
    {

        self::$sent[] = [
            'name' => $name,
            'value' => $value,
            'options' => $options
        ];

        return self::$result;

    }

}
