<?php

declare(strict_types=1);

namespace App\Report;

final class ParsedSystem
{
    /**
     * @param array<int, SystemSlot> $slots keyed by position 1..16
     * @param list<string> $warnings
     */
    public function __construct(
        public readonly ?int $galaxy,
        public readonly int $sysX,
        public readonly int $sysY,
        public readonly \DateTimeImmutable $observedAt,
        public readonly bool $observedAtFromText,
        public readonly array $slots,
        public readonly array $warnings,
    ) {
    }

    public function slot(int $position): ?SystemSlot
    {
        return $this->slots[$position] ?? null;
    }

    /** @return list<SystemSlot> */
    public function ofKind(SlotKind $kind): array
    {
        return array_values(array_filter($this->slots, static fn (SystemSlot $s): bool => $s->kind === $kind));
    }
}
