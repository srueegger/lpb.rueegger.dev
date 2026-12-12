<?php

declare(strict_types=1);

namespace App\Auth;

/** Login refused; the message is shown to the user. */
final class AuthDenied extends \RuntimeException
{
}
