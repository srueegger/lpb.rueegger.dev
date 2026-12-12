<?php

declare(strict_types=1);

namespace App\Core;

final class HttpException extends \RuntimeException
{
    public function __construct(public readonly int $status, string $message = '')
    {
        parent::__construct($message, $status);
    }

    public static function notFound(string $message = 'Seite nicht gefunden.'): self
    {
        return new self(404, $message);
    }

    public static function forbidden(string $message = 'Keine Berechtigung.'): self
    {
        return new self(403, $message);
    }
}
