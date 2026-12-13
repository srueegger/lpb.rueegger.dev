<?php

declare(strict_types=1);

namespace App\Report;

final class SystemSlot
{
    public function __construct(
        public readonly int $position,
        public readonly SlotKind $kind,
        public readonly ?string $allianceTag = null,
        public readonly ?string $planetName = null,
        public readonly ?string $playerName = null,
        /** Player status from the suffix, e.g. "(u)": inactive, vacation, newbie or null. */
        public readonly ?string $playerStatus = null,
        /** The raw suffix letters, e.g. "u" or "i". */
        public readonly ?string $statusCode = null,
        /** A debris field ("#" in the TF column). */
        public readonly bool $debris = false,
    ) {
    }
}
