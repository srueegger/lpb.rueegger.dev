<?php

declare(strict_types=1);

namespace App\Report;

final class ReportValue
{
    public function __construct(
        public readonly Section $section,
        public readonly string $key,
        public readonly ?string $raw,
        public readonly ?int $number,
        public readonly ValueKind $kind,
        /** False if the key or value format was not recognised; shown highlighted in the preview. */
        public readonly bool $known,
    ) {
    }
}
