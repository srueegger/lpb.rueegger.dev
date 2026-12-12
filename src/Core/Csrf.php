<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    private const KEY = '_csrf';

    public static function token(): string
    {
        $token = Session::get(self::KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set(self::KEY, $token);
        }
        return $token;
    }

    public static function verify(string $token): void
    {
        $expected = Session::get(self::KEY);
        if (!is_string($expected) || $expected === '' || !hash_equals($expected, $token)) {
            throw new HttpException(419, 'Das Formular ist abgelaufen. Bitte lade die Seite neu und versuche es noch einmal.');
        }
    }
}
