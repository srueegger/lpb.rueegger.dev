<?php

declare(strict_types=1);

namespace App\Controller;

use App\App;
use App\Core\HttpException;
use App\Core\Response;
use App\Core\Session;

abstract class Controller
{
    public function __construct(protected readonly App $app)
    {
    }

    /** @param array<string, mixed> $data */
    protected function render(string $template, array $data = [], int $status = 200): Response
    {
        return $this->app->view->render($template, $data, $status);
    }

    /** @param array{0: string, 1: string}|null $link url and label of a link shown in the message */
    protected function redirect(string $to, ?string $flash = null, string $type = 'success', ?array $link = null): Response
    {
        if ($flash !== null) {
            Session::flash($type, $flash, $link[0] ?? null, $link[1] ?? null);
        }
        return Response::redirect($to);
    }

    /**
     * @template T of array
     * @param T|null $row
     * @return T
     */
    protected function orNotFound(?array $row, string $message = 'Eintrag nicht gefunden.'): array
    {
        if ($row === null) {
            throw HttpException::notFound($message);
        }
        return $row;
    }

    /** Trims user input; empty strings become null. Limits length. */
    protected static function clean(string $value, int $maxLength = 2000): ?string
    {
        $value = trim(str_replace("\r\n", "\n", $value));
        return $value === '' ? null : mb_substr($value, 0, $maxLength);
    }
}
