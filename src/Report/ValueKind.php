<?php

declare(strict_types=1);

namespace App\Report;

enum ValueKind: string
{
    /** A plain count or amount, e.g. "43.153". */
    case Amount = 'amount';
    /** A level, e.g. "Stufe 21". */
    case Level = 'level';
    /** Free text, e.g. "nicht erkannt". */
    case Text = 'text';
    /** A line without a value (unrecognised). */
    case None = 'none';
}
