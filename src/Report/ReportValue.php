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

    /**
     * Individual levels of a level value; multi-mines have one per strand ("Stufe 28/28/27").
     *
     * @return list<int>
     */
    public function levels(): array
    {
        if ($this->kind !== ValueKind::Level || $this->raw === null) {
            return [];
        }
        preg_match_all('/\d+/', $this->raw, $matches);
        return array_map('intval', $matches[0]);
    }
}
